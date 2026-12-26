#!/usr/bin/env bash
# El vigía de www.bideplus.eus. Si www va a casa y casa deja de responder por Cloudflare desde aquí, devuelve www a
# Vercel; cuando vuelve a responder un buen rato seguido, la trae otra vez a casa. Lo lanza bideplus-vigia.timer cada
# 2 minutos.
#
#   vigia.sh            una pasada
#   vigia.sh estado     qué ve ahora y si www está en Vercel por el vigía
#   vigia.sh olvidar    www se queda donde esté (en Vercel): el vigía ya no la trae de vuelta
#
# Para qué: durante el fútbol los operadores españoles bloquean IPs de Cloudflare por orden judicial (LaLiga); si cae
# la de bideplus.eus, nadie en España llega a casa por Cloudflare, pero Vercel sí responde. También cubre una caída de
# Cloudflare o del túnel. La prueba va a casa.bideplus.eus, que tiene las mismas IPs de Cloudflare que www.
#
# Desde aquí solo se ven los bloqueos de nuestro operador (Euskaltel), y no todos bloquean la misma lista: el 6 de
# diciembre DIGI y Vodafone tenían 55 IPs de Cloudflare bloqueadas, Orange 47, Movistar 28 y MásMóvil ninguna. Por eso
# el vigía mira también hayahora.futbol, que mide los cinco grandes desde dentro de cada uno (VIGIA_FUTBOL en .env):
#   franja  (por defecto) mientras haya un bloqueo en marcha en algún operador, www en Vercel, bloqueen o no la
#           nuestra. Lo seguro: hayahora solo mide las IPs que ya conoce y puede tardar horas en ver una nueva.
#   ip      solo si las IPs de bideplus.eus salen bloqueadas en algún operador. Menos horas en Vercel, más riesgo.
#   no      solo lo que se ve desde aquí.
# Sin dato reciente de hayahora (caído, o sin red hacia él) se decide solo con lo de aquí, como antes.
#
# Solo trae de vuelta lo que sacó él o el vigía externo (infra/cloudflare/vigia-externo, que la saca si casa se queda
# sin luz o sin red): si www está en Vercel porque lo pusiste tú (cambio.sh vercel), no la toca.
# Con la fase 2 (Redis en casa), antes de salir manda a Upstash lo último (almacen reserva); mientras www va a Vercel,
# la reserva de cada 10 minutos (bin/reserva.sh) se para sola. Antes de volver suma a casa lo que llegó a Upstash
# mientras servía Vercel (almacen copiar).
set -euo pipefail
shopt -s inherit_errexit

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
ESTADO=${VIGIA_ESTADO:-/var/lib/bideplus-vigia}
PRUEBA=${VIGIA_PRUEBA:-https://casa.bideplus.eus/api/status}
# Algo que no va por Cloudflare: si tampoco responde, el que no tiene red es casa y no se decide nada.
CONTROL=${VIGIA_CONTROL:-https://www.google.com/generate_204}
# 2 fallos seguidos (unos 4 minutos) para salir; 15 aciertos seguidos (unos 30 minutos) para volver.
FALLOS=${VIGIA_FALLOS:-2}
ACIERTOS=${VIGIA_ACIERTOS:-15}
CAMBIO=${VIGIA_CAMBIO:-$INFRA/bin/cambio.sh}
DOCKER=${VIGIA_DOCKER:-docker}
# hayahora.futbol: unos 550 kB comprimidos, como mucho una descarga cada 4 minutos; un dato de más de 30 minutos no
# vale. «Bloqueo en marcha» es tener al menos 5 IPs de Cloudflare bloqueadas a la vez: fuera de los partidos hay 0 y
# en cada franja más de 20 a los diez minutos; las 1-4 que a veces se quedan de madrugada no cuentan.
FUTBOL_DATOS=${VIGIA_FUTBOL_DATOS:-https://hayahora.futbol/estado/data.json}
FUTBOL_CADA=${VIGIA_FUTBOL_CADA:-240}
FUTBOL_VIEJO=${VIGIA_FUTBOL_VIEJO:-1800}
FUTBOL_MINIMO=${VIGIA_FUTBOL_MINIMO:-5}

log() { echo "[vigia] $*"; }
env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }
compose() { "$DOCKER" compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" "$@"; }
fase2() { env_valor COMPOSE_PROFILES | grep -qw redis; }

MODO=${VIGIA_FUTBOL:-$(env_valor VIGIA_FUTBOL)}
case "${MODO:=franja}" in
  franja | ip | no) ;;
  *) log "AVISO: VIGIA_FUTBOL=$MODO no se entiende (franja, ip o no): se usa franja"; MODO=franja ;;
esac

# healthchecks.io (opcional, VIGIA_PING_URL en .env): un ping en cada pasada; «fail» mientras www está fuera por el
# vigía (te llega un correo al salir y otro al volver), y si dejan de llegar pings es que el vigía no corre.
avisar() {
  local URL
  URL=$(env_valor VIGIA_PING_URL)
  [ -n "$URL" ] || return 0
  if [ "${1:-}" = fail ]; then URL="$URL/fail"; fi
  curl -fsS -m 10 --retry 2 -o /dev/null "$URL" || true
}

contador() { cat "$ESTADO/$1" 2>/dev/null || echo 0; }

# El nombre y el puerto de la prueba, y sus IPs de Cloudflare.
RESTO=${PRUEBA#*://}
HOST=${RESTO%%/*}
PUERTO=443
case "$PRUEBA" in http://*) PUERTO=80 ;; esac
case "$HOST" in *:*) PUERTO=${HOST##*:}; HOST=${HOST%%:*} ;; esac
ips() { getent ahostsv4 "$HOST" 2>/dev/null | awk '{print $1}' | sort -u || true; }

# El dato de hayahora, descargado como mucho cada FUTBOL_CADA segundos; si la descarga falla, vale el anterior.
datos_futbol() {
  local FICHERO=$ESTADO/hayahora.json EDAD
  EDAD=$(( $(date +%s) - $(stat -c %Y "$FICHERO" 2>/dev/null || echo 0) ))
  [ "$EDAD" -ge "$FUTBOL_CADA" ] || return 0
  if curl -fsS -m 60 --compressed -o "$FICHERO.nuevo" "$FUTBOL_DATOS" 2>/dev/null \
      && jq -e '.data | type == "array"' "$FICHERO.nuevo" > /dev/null 2>&1; then
    mv -f "$FICHERO.nuevo" "$FICHERO"
  else
    rm -f "$FICHERO.nuevo"
    log "AVISO: no se ha podido descargar $FUTBOL_DATOS"
  fi
}

# ¿Tiene que estar www en Vercel por el fútbol? Escribe el porqué. 0: sí; 1: no; 2: no se sabe (sin dato reciente de
# hayahora), y entonces se decide solo con lo que se ve desde aquí.
futbol() {
  local NUESTRAS LINEA T NUESTRA CF POR
  if [ "$MODO" = no ]; then
    echo "no se mira (VIGIA_FUTBOL=no)"
    return 1
  fi
  # Sus avisos, por stderr: lo que sale por stdout es el porqué.
  datos_futbol >&2
  NUESTRAS=$(ips | jq -R . | jq -sc .)
  # Una línea: la hora del dato | operadores que bloquean las nuestras | IPs de Cloudflare bloqueadas | por operador.
  LINEA=$(jq -r --argjson ips "$NUESTRAS" '
      [.data[] | select((.stateChanges | last | .state) == true)] as $b
      | "\(.lastUpdate | strptime("%Y-%m-%d %H:%M:%SZ") | mktime)|\([$b[] | select(.ip | IN($ips[])) | .isp] | unique | join(", "))|\([$b[] | select(.description == "Cloudflare") | .ip] | unique | length)|\([$b[] | .isp] | group_by(.) | map("\(.[0]) \(length)") | join(", "))"
    ' "$ESTADO/hayahora.json" 2>/dev/null || true)
  IFS='|' read -r T NUESTRA CF POR <<<"$LINEA"
  case "$T" in
    '' | *[!0-9]*) echo "sin dato de hayahora.futbol"; return 2 ;;
  esac
  if [ $(( $(date +%s) - T )) -gt "$FUTBOL_VIEJO" ]; then
    echo "el dato de hayahora.futbol es de hace $(( ($(date +%s) - T) / 60 )) minutos: no vale"
    return 2
  fi
  if [ -n "$NUESTRA" ]; then
    echo "las IPs de bideplus.eus están bloqueadas en $NUESTRA"
    return 0
  fi
  if [ "$MODO" = franja ] && [ "$CF" -ge "$FUTBOL_MINIMO" ]; then
    echo "bloqueo del fútbol en marcha: $CF IPs de Cloudflare bloqueadas ($POR)"
    return 0
  fi
  if [ "$MODO" = ip ] && [ "$NUESTRAS" = '[]' ]; then
    echo "no se saben las IPs de $HOST"
    return 2
  fi
  echo "nada que nos afecte: $CF IPs de Cloudflare bloqueadas${POR:+ ($POR)}"
  return 1
}

# Responde si alguna de las IPs de Cloudflare de la prueba contesta bien (el navegador también prueba la otra).
responde() {
  local IPS IP
  IPS=$(ips)
  [ -n "$IPS" ] || return 1
  for IP in $IPS; do
    if curl -fsS -m 10 -o /dev/null --resolve "$HOST:$PUERTO:$IP" "$PRUEBA" 2>/dev/null; then
      return 0
    fi
  done
  return 1
}

donde() {
  local SALIDA
  local BIEN=si
  SALIDA=$("$CAMBIO" estado 2>&1) || BIEN=no
  # A dónde va www lo dice en su primera línea: si luego falla otra cosa (la consulta del túnel), eso sigue valiendo.
  case "$SALIDA" in
    *"va a CASA"*) echo casa ;;
    *"vigía externo"*)
      sed -n 's/.*vigía externo (\(.*\)).*/\1/p' <<<"$SALIDA" > "$ESTADO/marca"
      echo vercel-externo
      ;;
    *"va a VERCEL"*) echo vercel ;;
    *)
      if [ "$BIEN" = si ]; then echo otro; return 0; fi
      log "AVISO: no se sabe a dónde va www: $SALIDA" >&2
      echo nose
      ;;
  esac
}

salir() {
  local MOTIVO=$1
  rm -f "$ESTADO/sumar"
  if fase2; then
    compose run --rm -T almacen reserva || log "AVISO: la última reserva a Upstash ha fallado"
  fi
  "$CAMBIO" vercel
  echo "$(date -Is) ($MOTIVO)" > "$ESTADO/fuera"
  rm -f "$ESTADO/fallos" "$ESTADO/aciertos"
  log "www → Vercel: $MOTIVO. Volverá sola tras $ACIERTOS pasadas buenas seguidas."
  avisar fail
}

volver() {
  if fase2; then
    compose run --rm -T almacen copiar || { log "ERROR: no se ha podido sumar a casa lo de Upstash; www sigue en Vercel"; avisar fail; exit 1; }
  fi
  if ! "$CAMBIO" casa; then
    log "ERROR: cambio.sh casa no ha salido bien; www sigue en Vercel y se volverá a intentar"
    echo 0 > "$ESTADO/aciertos"
    avisar fail
    exit 1
  fi
  rm -f "$ESTADO/fuera" "$ESTADO/aciertos" "$ESTADO/fallos"
  if fase2; then
    # Unos minutos más llega gente a Vercel (lo que tardan en caducar las respuestas DNS de antes): lo que guarde allí
    # se suma a casa en las 5 pasadas siguientes (copiar no pisa nada, se puede repetir).
    echo 5 > "$ESTADO/sumar"
  fi
  log "www → casa otra vez"
  avisar
}

# Tras volver a casa, lo que aún llegue a Upstash se suma a casa unas pasadas más.
sumar_rezagados() {
  local N
  N=$(contador sumar)
  [ "$N" -gt 0 ] || return 0
  compose run --rm -T almacen copiar || log "AVISO: no se ha podido sumar a casa lo último de Upstash"
  N=$((N - 1))
  if [ "$N" -gt 0 ]; then echo "$N" > "$ESTADO/sumar"; else rm -f "$ESTADO/sumar"; fi
}

pasada() {
  local LUGAR N MOTIVO FUTBOL
  if ! curl -fsS -m 10 -o /dev/null "$CONTROL" 2>/dev/null; then
    log "casa no tiene salida a internet ($CONTROL no responde): no se decide nada"
    exit 0
  fi
  LUGAR=$(donde)
  # Si la ha sacado el vigía externo (casa sin red ni luz, por ejemplo), es como si la hubiera sacado este: se trae de
  # vuelta igual, con la suma de Upstash y mirando el fútbol.
  # Salvo si se le ha dicho que la olvide (olvidar): la marca sigue en el registro DNS y la volvería a tomar por suya.
  if [ "$LUGAR" = vercel-externo ]; then
    LUGAR=vercel
    if [ ! -f "$ESTADO/fuera" ] && [ -s "$ESTADO/olvidada" ] && cmp -s "$ESTADO/marca" "$ESTADO/olvidada"; then
      log "www está en Vercel por el vigía externo, pero se dijo que se quedara: no se trae"
    elif [ ! -f "$ESTADO/fuera" ]; then
      echo "$(date -Is) (el vigía externo: casa no respondía desde fuera)" > "$ESTADO/fuera"
      rm -f "$ESTADO/fallos" "$ESTADO/aciertos"
      log "www está en Vercel por el vigía externo: volverá sola tras $ACIERTOS pasadas buenas seguidas"
    fi
  fi
  # Solo hace falta mirar el fútbol si www está en casa o fuera por el vigía.
  FUTBOL=1
  if [ "$LUGAR" = casa ] || { [ "$LUGAR" = vercel ] && [ -f "$ESTADO/fuera" ]; }; then
    if MOTIVO=$(futbol); then FUTBOL=0; else FUTBOL=$?; fi
    if [ "$FUTBOL" = 2 ]; then
      log "AVISO: $MOTIVO; se decide solo con lo que se ve desde aquí"
    fi
  fi
  case "$LUGAR" in
    casa)
      rm -f "$ESTADO/fuera" "$ESTADO/aciertos"
      sumar_rezagados
      if [ "$FUTBOL" = 0 ]; then
        salir "$MOTIVO"
        return 0
      fi
      if responde; then
        echo 0 > "$ESTADO/fallos"
        avisar
        return 0
      fi
      N=$(( $(contador fallos) + 1 ))
      echo "$N" > "$ESTADO/fallos"
      log "casa no responde por Cloudflare ($N de $FALLOS)"
      if [ "$N" -ge "$FALLOS" ]; then
        salir "casa no responde por Cloudflare desde aquí"
      else
        avisar
      fi
      ;;
    vercel)
      if [ ! -f "$ESTADO/fuera" ]; then
        avisar
        return 0
      fi
      if [ "$FUTBOL" = 0 ]; then
        echo 0 > "$ESTADO/aciertos"
        log "www sigue en Vercel: $MOTIVO"
        avisar fail
        return 0
      fi
      if ! responde; then
        echo 0 > "$ESTADO/aciertos"
        log "www sigue en Vercel: casa aún no responde por Cloudflare"
        avisar fail
        return 0
      fi
      N=$(( $(contador aciertos) + 1 ))
      echo "$N" > "$ESTADO/aciertos"
      log "casa responde otra vez por Cloudflare ($N de $ACIERTOS)"
      if [ "$N" -ge "$ACIERTOS" ]; then
        volver
      else
        avisar fail
      fi
      ;;
    *)
      log "www no va ni a casa ni a Vercel (o no se sabe): no se toca"
      ;;
  esac
}

estado() {
  local MOTIVO
  "$CAMBIO" estado || true
  if responde; then
    log "casa responde por Cloudflare desde aquí ($PRUEBA)"
  else
    log "casa NO responde por Cloudflare desde aquí ($PRUEBA)"
  fi
  if MOTIVO=$(futbol); then
    log "fútbol ($MODO): $MOTIVO → www tiene que estar en Vercel"
  else
    log "fútbol ($MODO): $MOTIVO"
  fi
  if [ -f "$ESTADO/fuera" ]; then
    log "www está en Vercel por el vigía desde $(cat "$ESTADO/fuera"); aciertos seguidos: $(contador aciertos) de $ACIERTOS"
  else
    log "fallos seguidos: $(contador fallos) de $FALLOS"
  fi
}

mkdir -p "$ESTADO"
case "${1:-pasada}" in
  pasada) pasada ;;
  estado) estado ;;
  olvidar)
    rm -f "$ESTADO/marca"
    donde > /dev/null
    if [ -s "$ESTADO/marca" ]; then cp "$ESTADO/marca" "$ESTADO/olvidada"; fi
    rm -f "$ESTADO/fuera" "$ESTADO/aciertos"
    log "hecho: www se queda donde está y el vigía no la trae de vuelta"
    ;;
  *) echo "uso: $0 [pasada|estado|olvidar]" >&2; exit 1 ;;
esac
