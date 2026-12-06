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
# Cloudflare o del túnel. Desde aquí se ve igual que lo ve la gente: la prueba va a casa.bideplus.eus, que tiene las
# mismas IPs de Cloudflare que www.
#
# Solo trae de vuelta lo que sacó él: si www está en Vercel porque lo pusiste tú (cambio.sh vercel), no la toca.
# Con la fase 2 (Redis en casa), antes de salir manda a Upstash lo último (almacen reserva) y para la reserva; antes de
# volver suma a casa lo que llegó a Upstash mientras servía Vercel (almacen copiar) y la vuelve a poner.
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
SYSTEMCTL=${VIGIA_SYSTEMCTL:-systemctl}

log() { echo "[vigia] $*"; }
env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }
compose() { "$DOCKER" compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" "$@"; }
fase2() { env_valor COMPOSE_PROFILES | grep -qw redis; }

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

# Responde si alguna de las IPs de Cloudflare de la prueba contesta bien (el navegador también prueba la otra).
responde() {
  local RESTO HOST PUERTO IPS IP
  RESTO=${PRUEBA#*://}
  HOST=${RESTO%%/*}
  PUERTO=443
  case "$PRUEBA" in http://*) PUERTO=80 ;; esac
  case "$HOST" in *:*) PUERTO=${HOST##*:}; HOST=${HOST%%:*} ;; esac
  IPS=$(getent ahostsv4 "$HOST" 2>/dev/null | awk '{print $1}' | sort -u || true)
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
  SALIDA=$("$CAMBIO" estado 2>&1) || { log "AVISO: no se sabe a dónde va www: $SALIDA"; echo nose; return 0; }
  case "$SALIDA" in
    *"va a CASA"*) echo casa ;;
    *"va a VERCEL"*) echo vercel ;;
    *) echo otro ;;
  esac
}

salir() {
  rm -f "$ESTADO/sumar"
  if fase2; then
    compose run --rm -T almacen reserva || log "AVISO: la última reserva a Upstash ha fallado"
    "$SYSTEMCTL" stop bideplus-reserva.timer || true
  fi
  "$CAMBIO" vercel
  date -Is > "$ESTADO/fuera"
  rm -f "$ESTADO/fallos" "$ESTADO/aciertos"
  log "www → Vercel: casa no responde por Cloudflare desde aquí. Volverá sola tras $ACIERTOS pasadas buenas seguidas."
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
    "$SYSTEMCTL" start bideplus-reserva.timer || true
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
  local LUGAR N
  if ! curl -fsS -m 10 -o /dev/null "$CONTROL" 2>/dev/null; then
    log "casa no tiene salida a internet ($CONTROL no responde): no se decide nada"
    exit 0
  fi
  LUGAR=$(donde)
  case "$LUGAR" in
    casa)
      rm -f "$ESTADO/fuera" "$ESTADO/aciertos"
      sumar_rezagados
      if responde; then
        echo 0 > "$ESTADO/fallos"
        avisar
        return 0
      fi
      N=$(( $(contador fallos) + 1 ))
      echo "$N" > "$ESTADO/fallos"
      log "casa no responde por Cloudflare ($N de $FALLOS)"
      if [ "$N" -ge "$FALLOS" ]; then
        salir
      else
        avisar
      fi
      ;;
    vercel)
      if [ ! -f "$ESTADO/fuera" ]; then
        avisar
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
  "$CAMBIO" estado || true
  if responde; then
    log "casa responde por Cloudflare desde aquí ($PRUEBA)"
  else
    log "casa NO responde por Cloudflare desde aquí ($PRUEBA)"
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
  olvidar) rm -f "$ESTADO/fuera" "$ESTADO/aciertos"; log "hecho: www se queda donde está y el vigía no la trae de vuelta" ;;
  *) echo "uso: $0 [pasada|estado|olvidar]" >&2; exit 1 ;;
esac
