#!/usr/bin/env bash
# Despliegue de BidePlus en serverplusa. Las versiones las sube el despliegue nocturno de GitHub (paquete-casa.sh) a
# un bucket privado de R2; esto las baja, las comprueba y las pone. Lo lanza bideplus-deploy.timer cada 5 minutos.
# Si R2 no responde (los bloqueos de LaLiga a las IPs de Cloudflare), va por la segunda vía: la copia cifrada con age
# de la release «casa» de GitHub (paquete-casa-github.sh), que solo abre la clave del servidor (casa-age.key).
#
#   deploy.sh              si hay versión nueva en R2 (o en GitHub), la baja y la pone (sin nada nuevo, no hace nada)
#   deploy.sh estado       la versión que se sirve, la última pasada y su vía, las que hay y las retenidas
#   deploy.sh atras        vuelve a la versión anterior y retiene la actual (el temporizador no la vuelve a poner)
#   deploy.sh poner <v>    pone una versión ya descargada (y su commit deja de estar retenido)
#   deploy.sh reanudar     quita todas las retenciones: la próxima pasada pone la última de R2 (o de GitHub)
#
# Si la versión nueva no pasa las pruebas de humo (smoke.sh), vuelve sola a la anterior, la retiene y sale con error.
# Retener es por commit (lo último del nombre): la reconstrucción de la noche hace otra versión del mismo código y
# tampoco se pone hasta que llegue un commit nuevo o se reanude, venga de R2 o de GitHub. Si la que se deja y la que
# queda son del mismo commit, el fallo está en los datos y se retiene solo esa versión.
set -euo pipefail

BASE=${BIDEPLUS_BASE:-/srv/apps/bideplus}
RELEASES=$BASE/releases
INFRA="$(cd "$(dirname "$0")/.." && pwd)"
GUARDAR=3
ESPACIO_MINIMO_MB=3000
FORMATO_VERSION='^[0-9]{8}-[0-9]{6}-[0-9a-f]{7}$'
# R2 con tiempos cortos (como mucho un minuto sin respuesta). Los días de partido, los bloqueos de LaLiga tiran las
# IPs de R2 también en Euskaltel; sin tope, rclone esperaba hasta que systemd lo mataba a los 20 minutos.
R2_TIEMPOS=(--contimeout 15s --timeout 60s --low-level-retries 2 --retries 2)
R2_BLOQUEO='si es un «i/o timeout» un día de partido, son los bloqueos de LaLiga a las IPs de R2: la web sigue con la versión puesta y se reintenta en la siguiente pasada'
# La segunda vía: la release «casa» de GitHub por sus direcciones públicas de descarga, sin token (CASA_GITHUB_URL,
# del entorno, solo para probar). Tiempos como los de R2: 15 s para conectar y, bajando, un minuto a menos de 1 KB/s
# es un corte. La descarga redirige a otro dominio de GitHub: solo por https.
GITHUB_CASA=${CASA_GITHUB_URL:-https://github.com/Garridoparrayeray/bizkaibus-renewed/releases/download/casa}
GITHUB_TIEMPOS=(--connect-timeout 15 --speed-limit 1024 --speed-time 60 --retry 2 --retry-delay 5)
# Los bloqueos duran horas. R2 un día entero sin responder es otra cosa (el token, rclone): aunque todo llegue por
# GitHub, el ping va como «fail» para que healthchecks.io avise.
R2_AVISO_HORAS=24

log() { echo "[deploy] $*"; }
falla() { echo "[deploy] ERROR: $*" >&2; avisar fail "$*${VIA:+ (vía $VIA)}"; exit 1; }

compose() { docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" "$@"; }

# Un valor de .env sin cargarlo entero en el shell (los tokens nunca salen por pantalla).
env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }

# La clave privada de age que abre la copia de GitHub: CASA_AGE_IDENTITY (del entorno o de .env) o, sin ella,
# casa-age.key junto a .env. Solo vale con permisos 600, y nunca se enseña.
IDENTIDAD=${CASA_AGE_IDENTITY:-$(env_valor CASA_AGE_IDENTITY)}
IDENTIDAD=${IDENTIDAD:-$INFRA/casa-age.key}

# Por dónde ha llegado la última versión en esta pasada (R2 o GitHub) y desde cuándo no responde R2 (la hora del
# fichero; se borra en cuanto R2 vuelve a responder).
VIA=""
NOTA=""
R2_CAIDO=$BASE/.r2-sin-respuesta

# healthchecks.io (opcional, DEPLOY_PING_URL en .env): un ping en cada pasada buena y «fail» con cada error, con lo
# que ha pasado y por qué vía (healthchecks.io lo enseña en su registro); si dejan de llegar, avisa. Lo de cada pasada
# del temporizador queda también en $BASE/ultima-pasada, para deploy.sh estado.
PASADA=0
avisar() {
  local URL TEXTO=${2:-}
  if [ "$PASADA" = 1 ]; then
    if [ "$1" = fail ]; then
      echo "$(date '+%F %R') FALLA: $TEXTO" > "$BASE/ultima-pasada" || true
    else
      echo "$(date '+%F %R') bien: $TEXTO" > "$BASE/ultima-pasada" || true
    fi
  fi
  URL=$(env_valor DEPLOY_PING_URL)
  [ -n "$URL" ] || return 0
  if [ "$1" = fail ]; then URL="$URL/fail"; fi
  curl -fsS -m 10 --retry 2 -o /dev/null --data-raw "$TEXTO" "$URL" || true
}

# rclone desde R2; si falla, sus dos últimas líneas al registro.
r2() {
  rclone copyto "${R2_TIEMPOS[@]}" "$@" 2>"$TMP/rclone.log" && return 0
  tail -n 2 "$TMP/rclone.log" >&2
  return 1
}

# github <fichero de la release> <destino> [más opciones de curl]: sale con el código de curl (22, la release no lo
# tiene) y, si falla, deja su línea de error en el registro.
github() {
  local FICHERO=$1 DESTINO=$2 RC=0
  shift 2
  curl -fsSL --proto-redir =https "${GITHUB_TIEMPOS[@]}" "$@" -o "$DESTINO" "$GITHUB_CASA/$FICHERO" \
    2>"$TMP/curl.log" || RC=$?
  if [ "$RC" != 0 ]; then
    tail -n 1 "$TMP/curl.log" >&2
  fi
  return "$RC"
}

# Si la segunda vía está lista (age instalado y la clave con permisos 600) o por qué no. Nunca lee la clave.
segunda_via() {
  local PERMISOS
  if ! command -v age >/dev/null; then
    echo "falta age (apt install -y age)"
    return 1
  fi
  if [ ! -f "$IDENTIDAD" ]; then
    echo "no está la clave $IDENTIDAD (se hace una vez: CASA.md, sección 4)"
    return 1
  fi
  PERMISOS=$(stat -c %a "$IDENTIDAD")
  if [ "$PERMISOS" != 600 ]; then
    echo "la clave $IDENTIDAD tiene permisos $PERMISOS y tienen que ser 600 (chmod 600 $IDENTIDAD)"
    return 1
  fi
  echo "lista (clave $IDENTIDAD)"
}

# La vía de la pasada, para el registro, el ping y deploy.sh estado.
via_texto() {
  if [ "$VIA" = GitHub ] && [ -f "$R2_CAIDO" ]; then
    echo "GitHub (R2 no responde desde $(date -r "$R2_CAIDO" '+%F %R'))"
  else
    echo "$VIA"
  fi
}

actual() { basename "$(readlink "$BASE/current" 2>/dev/null || echo ninguna)"; }

# Las retenidas, una por línea en $BASE/retenida: una versión (solo esa) o «*-<commit>» (todas las de ese commit).
RETENIDAS=$BASE/retenida
cubre() { [ "$1" = "$2" ] || [ "$1" = "*-${2##*-}" ]; }
retenida() {
  local LINEA
  [ -f "$RETENIDAS" ] || return 1
  while read -r LINEA; do
    cubre "$LINEA" "$1" && return 0
  done < "$RETENIDAS"
  return 1
}
# retener <la que falla> <la que se queda>
retener() {
  local LINEA="*-${1##*-}"
  if [ "${1##*-}" = "${2##*-}" ]; then LINEA=$1; fi
  retenida "$1" || echo "$LINEA" >> "$RETENIDAS"
}
soltar() {
  local LINEA
  [ -f "$RETENIDAS" ] || return 0
  while read -r LINEA; do
    cubre "$LINEA" "$1" || echo "$LINEA"
  done < "$RETENIDAS" > "$RETENIDAS.nueva"
  mv -f "$RETENIDAS.nueva" "$RETENIDAS"
  [ -s "$RETENIDAS" ] || rm -f "$RETENIDAS"
}

# Las versiones descargadas, de la más vieja a la más nueva (el nombre empieza por la fecha).
versiones() { find "$RELEASES" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | grep -E "$FORMATO_VERSION" | sort; }
# mas_nueva <a> <b>: si la versión a es de después que b (por la fecha y la hora del nombre).
mas_nueva() { (( 10#${1:0:8}${1:9:6} > 10#${2:0:8}${2:9:6} )); }
# « (de R2)» o « (de GitHub)»: por dónde se bajó una versión (las de antes de la segunda vía no lo saben).
de_donde() {
  if [ -f "$RELEASES/$1/bajada" ]; then
    echo " (de $(cut -d' ' -f1 "$RELEASES/$1/bajada"))"
  fi
}

# Tras cada cambio de versión, como hace Vercel al desplegar: fuera la caché de Cloudflare (las páginas y /app/version
# cuentan con eso). Necesita CF_ZONE_ID y CF_PURGE_TOKEN (permiso «Zone › Cache Purge» de bideplus.eus).
vaciar_cloudflare() {
  local ZONA TOKEN
  ZONA=$(env_valor CF_ZONE_ID)
  TOKEN=$(env_valor CF_PURGE_TOKEN)
  if [ -z "$ZONA" ] || [ -z "$TOKEN" ]; then
    log "sin CF_ZONE_ID o CF_PURGE_TOKEN: la caché de Cloudflare no se vacía"
    return 0
  fi
  if curl -fsS -m 20 -X POST "https://api.cloudflare.com/client/v4/zones/$ZONA/purge_cache" \
      -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
      --data '{"purge_everything":true}' -o /dev/null; then
    log "caché de Cloudflare vaciada"
  else
    log "AVISO: no se ha podido vaciar la caché de Cloudflare"
  fi
}

# nginx comprueba la configuración de la versión nueva antes de ponerla.
probar_nginx() {
  compose exec -T web sh -c "sed 's#/srv/apps/bideplus/current/#$RELEASES/$1/#g' /etc/nginx/bideplus/nginx.conf > /tmp/prueba.conf && nginx -t -q -c /tmp/prueba.conf"
}

cambiar_a() {
  ln -sfn "releases/$1" "$BASE/.current-nuevo"
  mv -Tf "$BASE/.current-nuevo" "$BASE/current"
  compose exec -T web nginx -c /etc/nginx/bideplus/nginx.conf -s reload
  # USR2: PHP-FPM recarga sus procesos sin cortar las peticiones en curso, con la caché de OPcache vacía.
  compose kill -s USR2 app >/dev/null
  sleep 3
}

# La versión puesta que aún no ha pasado las pruebas y la buena de antes («nueva anterior»). Si el despliegue se corta a
# medias (un reinicio, un corte de luz), la pasada siguiente la ve y las repite, en vez de darla por buena.
POR_COMPROBAR="$BASE/por-comprobar"
sin_comprobar() { [ "$(cut -d' ' -f1 "$POR_COMPROBAR" 2>/dev/null)" = "$1" ]; }

poner() {
  local NUEVA=$1 ANTERIOR
  [ -f "$RELEASES/$NUEVA/casa/nginx-server.conf" ] || falla "no está descargada la versión $NUEVA"
  ANTERIOR=$(actual)
  if sin_comprobar "$ANTERIOR"; then ANTERIOR=$(cut -d' ' -f2 "$POR_COMPROBAR"); fi
  # La primera vez nginx y PHP aún no están en marcha (nginx arranca aunque no haya versión).
  compose up -d --wait --wait-timeout 180 web app >/dev/null || falla "no arrancan nginx y PHP (docker compose logs web app)"
  probar_nginx "$NUEVA" || falla "nginx no acepta la configuración de $NUEVA"
  log "poniendo $NUEVA (antes: $ANTERIOR)"
  echo "$NUEVA $ANTERIOR" > "$POR_COMPROBAR"
  cambiar_a "$NUEVA"
  if ! "$INFRA/bin/smoke.sh" http://127.0.0.1:8090 "$(jq -r .commit "$RELEASES/$NUEVA/casa/version.json")"; then
    if [ -d "$RELEASES/$ANTERIOR" ]; then
      log "la versión $NUEVA no pasa las pruebas: vuelvo a $ANTERIOR"
      cambiar_a "$ANTERIOR"
      retener "$NUEVA" "$ANTERIOR"
      rm -f "$POR_COMPROBAR"
    fi
    falla "la versión $NUEVA no pasa las pruebas de humo"
  fi
  vaciar_cloudflare
  rm -f "$POR_COMPROBAR"
  log "servida: $NUEVA"
}

# Los restos de una descarga cortada. También antes de mirar el espacio: sin sitio, no se llegaba nunca a borrarlos.
podar_restos() { find "$RELEASES" -mindepth 1 -maxdepth 1 -type d -name '.*' -mmin +60 -exec rm -rf {} +; }

podar() {
  local SERVIDA
  SERVIDA=$(actual)
  podar_restos
  # Con solo la servida en disco (un servidor recién montado), grep no saca nada y sale con 1: no es un error.
  { versiones | grep -vxF "$SERVIDA" || true; } | head -n "-$((GUARDAR - 1))" | while read -r VIEJA; do
    log "borrando la versión vieja $VIEJA"
    rm -rf "${RELEASES:?}/$VIEJA"
  done
  # La caché de feeds de la app (Core\Cache) en /tmp: lo que lleva un día sin tocarse ya no sirve.
  compose exec -T app find /tmp -maxdepth 1 -name 'bizkaibusplus_*' -mmin +1440 -delete 2>/dev/null || true
}

# Un campo de la ficha de la última versión ($TMP/ultima.json); vacío si no está o la ficha no es JSON.
campo() { jq -r ".$1 // empty" "$TMP/ultima.json" 2>/dev/null || true; }

# La ficha de la última versión: latest.json de R2 o, si R2 no responde, casa.json de la copia de GitHub. Deja VIA,
# NUEVA, FICHERO, BYTES (lo que se baja), HUELLA (la del paquete, la misma por las dos vías) y, por GitHub, HUELLA_AGE
# (la del fichero cifrado). Si no llega por ninguna de las dos, falla como siempre.
leer_ultima() {
  local MOTIVO RC=0
  REMOTO=$(env_valor R2_REMOTO)
  [ -n "$REMOTO" ] || falla "falta R2_REMOTO en .env (el remoto de rclone y el bucket, p. ej. r2casa:bideplus-casa)"
  if r2 "$REMOTO/latest.json" "$TMP/ultima.json"; then
    rm -f "$R2_CAIDO"
    VIA=R2
    NUEVA=$(campo version)
    FICHERO=$(campo file)
    HUELLA=$(campo sha256)
    BYTES=$(campo bytes)
    return 0
  fi
  [ -f "$R2_CAIDO" ] || touch "$R2_CAIDO"
  if ! MOTIVO=$(segunda_via); then
    log "sin segunda vía por GitHub: $MOTIVO"
    falla "no se puede leer latest.json de $REMOTO ($R2_BLOQUEO)"
  fi
  log "no se puede leer latest.json de $REMOTO: pruebo la segunda vía, la copia cifrada de GitHub"
  github casa.json "$TMP/ultima.json" -m 60 || RC=$?
  # paquete-casa-github.sh sube casa.json.nuevo, borra el viejo y lo renombra: a medias, solo está el nuevo.
  if [ "$RC" = 22 ]; then
    RC=0
    github casa.json.nuevo "$TMP/ultima.json" -m 60 || RC=$?
  fi
  [ "$RC" = 0 ] || falla "no se puede leer latest.json de $REMOTO ($R2_BLOQUEO) ni casa.json de la copia de GitHub"
  VIA=GitHub
  NUEVA=$(campo version)
  FICHERO=$(campo file)
  HUELLA=$(campo sha256)
  HUELLA_AGE=$(campo sha256_age)
  BYTES=$(campo bytes_age)
  # Lo que se pide a GitHub sale de la ficha: solo un nombre de versión, nada de rutas.
  if [ "$FICHERO" != "$NUEVA.tar.zst.age" ] || ! [[ "$HUELLA" =~ ^[0-9a-f]{64}$ ]] \
      || ! [[ "$HUELLA_AGE" =~ ^[0-9a-f]{64}$ ]] || ! [[ "$BYTES" =~ ^[0-9]+$ ]]; then
    falla "casa.json de GitHub no cuadra (fichero, huellas o tamaño): no se baja nada"
  fi
}

# El paquete por la segunda vía: baja el cifrado, comprueba su huella y lo abre con la clave del servidor. La huella
# del paquete ya abierto se comprueba después, igual que la de R2.
bajar_de_github() {
  github "$FICHERO" "$TMP/paquete.tar.zst.age" || falla "no se puede bajar $FICHERO de GitHub"
  echo "$HUELLA_AGE  $TMP/paquete.tar.zst.age" | sha256sum -c --quiet - \
    || falla "la huella de $FICHERO (cifrado, de GitHub) no coincide"
  if ! age -d -i "$IDENTIDAD" -o "$TMP/paquete.tar.zst" "$TMP/paquete.tar.zst.age" 2>"$TMP/age.log"; then
    tail -n 1 "$TMP/age.log" >&2
    falla "no se puede abrir $FICHERO con la clave $IDENTIDAD (¿es la pareja de CASA_AGE_RECIPIENT en GitHub?)"
  fi
  rm -f "$TMP/paquete.tar.zst.age"
}

bajar_si_hay_nueva() {
  local SERVIDA LIBRE
  leer_ultima
  [[ "$NUEVA" =~ $FORMATO_VERSION ]] || falla "la ficha de $VIA trae una versión rara: $NUEVA"
  SERVIDA=$(actual)
  if [ "$NUEVA" = "$SERVIDA" ]; then
    if sin_comprobar "$SERVIDA"; then
      log "$SERVIDA se puso pero no llegó a pasar las pruebas: se repiten"
      poner "$SERVIDA"
    fi
    return 0
  fi
  if retenida "$NUEVA"; then
    log "la última ($NUEVA) es de un commit retenido: no se pone (deploy.sh reanudar para quitarlo)"
    NOTA="la última ($NUEVA) está retenida"
    return 0
  fi
  # La copia de GitHub puede ir por detrás de R2 (si un día no se subió): por ella nunca se vuelve atrás.
  if [ "$VIA" = GitHub ] && [[ "$SERVIDA" =~ $FORMATO_VERSION ]] && ! mas_nueva "$NUEVA" "$SERVIDA"; then
    log "la copia de GitHub ($NUEVA) no es más nueva que la servida ($SERVIDA): no se pone"
    NOTA="la copia de GitHub ($NUEVA) es más vieja"
    return 0
  fi
  if [ ! -d "$RELEASES/$NUEVA" ]; then
    podar_restos
    LIBRE=$(df --output=avail -m "$BASE" | tail -n 1)
    [ "$LIBRE" -ge "$ESPACIO_MINIMO_MB" ] || falla "quedan $LIBRE MB en $BASE y hacen falta $ESPACIO_MINIMO_MB"
    log "bajando $NUEVA de $VIA ($(( ${BYTES:-0} / 1048576 )) MB)"
    if [ "$VIA" = GitHub ]; then
      bajar_de_github
    else
      r2 "$REMOTO/$FICHERO" "$TMP/paquete.tar.zst" || falla "no se puede bajar $FICHERO ($R2_BLOQUEO)"
    fi
    echo "$HUELLA  $TMP/paquete.tar.zst" | sha256sum -c --quiet - || falla "la huella de $FICHERO no coincide"
    rm -rf "$RELEASES/.$NUEVA"
    mkdir -p "$RELEASES/.$NUEVA"
    zstd -dcq "$TMP/paquete.tar.zst" | tar -x -C "$RELEASES/.$NUEVA" --no-same-owner
    chmod -R a+rX "$RELEASES/.$NUEVA"
    [ -f "$RELEASES/.$NUEVA/app/api/index.php" ] && [ -f "$RELEASES/.$NUEVA/casa/nginx-server.conf" ] \
      || falla "al paquete $NUEVA le falta la app o la configuración de nginx"
    echo "$VIA $(date '+%F %R')" > "$RELEASES/.$NUEVA/bajada"
    mv "$RELEASES/.$NUEVA" "$RELEASES/$NUEVA"
  fi
  poner "$NUEVA"
}

mkdir -p "$RELEASES"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

# estado solo lee: va sin el cerrojo, y dice si hay un despliegue en marcha.
if [ "${1:-}" = estado ]; then
  SERVIDA=$(actual)
  echo "servida:   $SERVIDA$(de_donde "$SERVIDA")"
  if [ -s "$BASE/ultima-pasada" ]; then
    echo "pasada:    $(cat "$BASE/ultima-pasada")"
  fi
  if [ -f "$R2_CAIDO" ]; then
    echo "R2:        sin responder desde $(date -r "$R2_CAIDO" '+%F %R')"
  fi
  if MOTIVO=$(segunda_via); then
    echo "GitHub:    segunda vía $MOTIVO"
  else
    echo "GitHub:    SIN segunda vía: $MOTIVO"
  fi
  if [ -s "$RETENIDAS" ]; then
    echo "retenidas:"
    sed -E 's/^\*-(.*)$/  todas las del commit \1/; t; s/^/  solo /' "$RETENIDAS"
  else
    echo "retenidas: ninguna"
  fi
  echo "en disco:"
  versiones | sort -r | while read -r V; do
    echo "  $V$(de_donde "$V")"
  done
  if [ -e "$BASE/.deploy.lock" ] && ! flock -n "$BASE/.deploy.lock" true; then
    echo "en marcha: un despliegue (systemctl status bideplus-deploy)"
  fi
  exit 0
fi

exec 9>"$BASE/.deploy.lock"
if ! flock -n 9; then
  log "ya hay otro despliegue en marcha"
  exit 0
fi

case "${1:-}" in
  '')
    PASADA=1
    bajar_si_hay_nueva
    podar
    TEXTO="vía $(via_texto): servida $(actual)${NOTA:+; $NOTA}"
    if [ "$VIA" = GitHub ]; then
      log "$TEXTO"
    fi
    if [ "$VIA" = GitHub ] && [ -n "$(find "$R2_CAIDO" -mmin +$((R2_AVISO_HORAS * 60)) 2>/dev/null)" ]; then
      log "AVISO: R2 lleva más de $R2_AVISO_HORAS horas sin responder: no son los bloqueos del fútbol (rclone lsf $REMOTO)"
      avisar fail "R2 lleva más de $R2_AVISO_HORAS horas sin responder; $TEXTO"
    else
      avisar ok "$TEXTO"
    fi
    ;;
  atras)
    SERVIDA=$(actual)
    ANTERIOR=$(versiones | grep -B1 -xF "$SERVIDA" | head -n 1)
    [ -n "$ANTERIOR" ] && [ "$ANTERIOR" != "$SERVIDA" ] || falla "no hay versión anterior a $SERVIDA en disco"
    retener "$SERVIDA" "$ANTERIOR"
    soltar "$ANTERIOR"
    poner "$ANTERIOR"
    ;;
  poner)
    [[ "${2:-}" =~ $FORMATO_VERSION ]] || falla "uso: deploy.sh poner <versión> (deploy.sh estado las lista)"
    soltar "$2"
    poner "$2"
    ;;
  reanudar)
    rm -f "$RETENIDAS"
    log "sin retenciones: la próxima pasada pone la última de R2 (o de GitHub, si R2 no responde)"
    ;;
  *)
    sed -n '2,16p' "$0"
    exit 2
    ;;
esac
