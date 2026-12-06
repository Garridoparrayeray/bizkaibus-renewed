#!/usr/bin/env bash
# Despliegue de BidePlus en serverplusa. Las versiones las sube el despliegue nocturno de GitHub (paquete-casa.sh) a
# un bucket privado de R2; esto las baja, las comprueba y las pone. Lo lanza bideplus-deploy.timer cada 5 minutos.
#
#   deploy.sh              si hay versión nueva en R2, la baja y la pone (sin nada nuevo, no hace nada)
#   deploy.sh estado       la versión que se sirve, las que hay y las retenidas
#   deploy.sh atras        vuelve a la versión anterior y retiene la actual (el temporizador no la vuelve a poner)
#   deploy.sh poner <v>    pone una versión ya descargada (y su commit deja de estar retenido)
#   deploy.sh reanudar     quita todas las retenciones: la próxima pasada pone la última de R2
#
# Si la versión nueva no pasa las pruebas de humo (smoke.sh), vuelve sola a la anterior, la retiene y sale con error.
# Retener es por commit (lo último del nombre): la reconstrucción de la noche hace otra versión del mismo código y
# tampoco se pone hasta que llegue un commit nuevo o se reanude. Si la que se deja y la que queda son del mismo commit,
# el fallo está en los datos y se retiene solo esa versión.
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

log() { echo "[deploy] $*"; }
falla() { echo "[deploy] ERROR: $*" >&2; avisar fail; exit 1; }

compose() { docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" "$@"; }

# Un valor de .env sin cargarlo entero en el shell (los tokens nunca salen por pantalla).
env_valor() { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null | tail -n 1 | tr -d '"'"'"; }

# healthchecks.io (opcional, DEPLOY_PING_URL en .env): un ping en cada pasada buena; si dejan de llegar, avisa.
avisar() {
  local URL
  URL=$(env_valor DEPLOY_PING_URL)
  [ -n "$URL" ] || return 0
  if [ "${1:-}" = fail ]; then URL="$URL/fail"; fi
  curl -fsS -m 10 --retry 2 -o /dev/null "$URL" || true
}

# rclone desde R2; si falla, sus dos últimas líneas al registro.
r2() {
  rclone copyto "${R2_TIEMPOS[@]}" "$@" 2>"$TMP/rclone.log" && return 0
  tail -n 2 "$TMP/rclone.log" >&2
  return 1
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

poner() {
  local NUEVA=$1 ANTERIOR
  [ -f "$RELEASES/$NUEVA/casa/nginx-server.conf" ] || falla "no está descargada la versión $NUEVA"
  ANTERIOR=$(actual)
  # La primera vez nginx y PHP aún no están en marcha (nginx arranca aunque no haya versión).
  compose up -d --wait --wait-timeout 180 web app >/dev/null || falla "no arrancan nginx y PHP (docker compose logs web app)"
  probar_nginx "$NUEVA" || falla "nginx no acepta la configuración de $NUEVA"
  log "poniendo $NUEVA (antes: $ANTERIOR)"
  cambiar_a "$NUEVA"
  if ! "$INFRA/bin/smoke.sh" http://127.0.0.1:8090 "$(jq -r .commit "$RELEASES/$NUEVA/casa/version.json")"; then
    if [ -d "$RELEASES/$ANTERIOR" ]; then
      log "la versión $NUEVA no pasa las pruebas: vuelvo a $ANTERIOR"
      cambiar_a "$ANTERIOR"
      retener "$NUEVA" "$ANTERIOR"
    fi
    falla "la versión $NUEVA no pasa las pruebas de humo"
  fi
  vaciar_cloudflare
  log "servida: $NUEVA"
}

podar() {
  local SERVIDA
  SERVIDA=$(actual)
  find "$RELEASES" -mindepth 1 -maxdepth 1 -type d -name '.*' -mmin +60 -exec rm -rf {} +
  # Con solo la servida en disco (un servidor recién montado), grep no saca nada y sale con 1: no es un error.
  { versiones | grep -vxF "$SERVIDA" || true; } | head -n "-$((GUARDAR - 1))" | while read -r VIEJA; do
    log "borrando la versión vieja $VIEJA"
    rm -rf "${RELEASES:?}/$VIEJA"
  done
  # La caché de feeds de la app (Core\Cache) en /tmp: lo que lleva un día sin tocarse ya no sirve.
  compose exec -T app find /tmp -maxdepth 1 -name 'bizkaibusplus_*' -mmin +1440 -delete 2>/dev/null || true
}

bajar_si_hay_nueva() {
  local REMOTO NUEVA FICHERO HUELLA LIBRE
  REMOTO=$(env_valor R2_REMOTO)
  [ -n "$REMOTO" ] || falla "falta R2_REMOTO en .env (el remoto de rclone y el bucket, p. ej. r2casa:bideplus-casa)"
  r2 "$REMOTO/latest.json" "$TMP/latest.json" || falla "no se puede leer latest.json de $REMOTO ($R2_BLOQUEO)"
  NUEVA=$(jq -r .version "$TMP/latest.json")
  [[ "$NUEVA" =~ $FORMATO_VERSION ]] || falla "latest.json trae una versión rara: $NUEVA"
  if [ "$NUEVA" = "$(actual)" ]; then
    return 0
  fi
  if retenida "$NUEVA"; then
    log "la última ($NUEVA) es de un commit retenido: no se pone (deploy.sh reanudar para quitarlo)"
    return 0
  fi
  if [ ! -d "$RELEASES/$NUEVA" ]; then
    LIBRE=$(df --output=avail -m "$BASE" | tail -n 1)
    [ "$LIBRE" -ge "$ESPACIO_MINIMO_MB" ] || falla "quedan $LIBRE MB en $BASE y hacen falta $ESPACIO_MINIMO_MB"
    FICHERO=$(jq -r .file "$TMP/latest.json")
    HUELLA=$(jq -r .sha256 "$TMP/latest.json")
    log "bajando $NUEVA ($(( $(jq -r .bytes "$TMP/latest.json") / 1048576 )) MB)"
    r2 "$REMOTO/$FICHERO" "$TMP/paquete.tar.zst" || falla "no se puede bajar $FICHERO ($R2_BLOQUEO)"
    echo "$HUELLA  $TMP/paquete.tar.zst" | sha256sum -c --quiet - || falla "la huella de $FICHERO no coincide"
    rm -rf "$RELEASES/.$NUEVA"
    mkdir -p "$RELEASES/.$NUEVA"
    zstd -dcq "$TMP/paquete.tar.zst" | tar -x -C "$RELEASES/.$NUEVA" --no-same-owner
    chmod -R a+rX "$RELEASES/.$NUEVA"
    [ -f "$RELEASES/.$NUEVA/app/api/index.php" ] && [ -f "$RELEASES/.$NUEVA/casa/nginx-server.conf" ] \
      || falla "al paquete $NUEVA le falta la app o la configuración de nginx"
    mv "$RELEASES/.$NUEVA" "$RELEASES/$NUEVA"
  fi
  poner "$NUEVA"
}

mkdir -p "$RELEASES"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

# estado solo lee: va sin el cerrojo, y dice si hay un despliegue en marcha.
if [ "${1:-}" = estado ]; then
  echo "servida:   $(actual)"
  if [ -s "$RETENIDAS" ]; then
    echo "retenidas:"
    sed -E 's/^\*-(.*)$/  todas las del commit \1/; t; s/^/  solo /' "$RETENIDAS"
  else
    echo "retenidas: ninguna"
  fi
  echo "en disco:"
  versiones | sort -r | sed 's/^/  /'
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
    bajar_si_hay_nueva
    podar
    avisar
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
    log "sin retenciones: la próxima pasada pone la última de R2"
    ;;
  *)
    sed -n '2,16p' "$0"
    exit 2
    ;;
esac
