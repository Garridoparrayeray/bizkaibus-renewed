#!/usr/bin/env bash
# Los trabajos de BidePlus en serverplusa: la captura continua del directo de todas las redes y el recalibrado de cada
# noche, lo que hacía el workflow «Ritmo de los buses» de GitHub (ver docker-compose.trabajos.yml y trabajos/).
# Como root:
#
#   trabajos.sh preparar            una vez: la copia de la app con el motor, las carpetas, la imagen y los acumulados
#                                   de GitHub para no empezar de cero (semilla)
#   trabajos.sh semilla [--forzar]  vuelve a bajar los acumulados de GitHub (con --forzar, pisando los del disco)
#   trabajos.sh recalibrar          lo de cada noche (bideplus-recalibrado.timer): actualiza la copia, recalibra y sube
#                                   el resultado al motor (TRABAJOS_PUBLICAR=1) o lo aparta para compararlo (0)
#   trabajos.sh estado              qué está en marcha, el disco, los últimos bloques y el último recalibrado
#   trabajos.sh comparar <día>      casa frente a GitHub un día (AAAA-MM-DD): capturas, muestras y recalibrado
#   trabajos.sh devolver            vuelta atrás: los acumulados del disco a la release pace-data de GitHub, para que su
#                                   captura siga donde lo dejó casa (con GITHUB_DEVOLVER_TOKEN en .env; ver README.md)
set -euo pipefail
shopt -s inherit_errexit

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
COPIA=${TRABAJOS_COPIA:-/srv/apps/bideplus-trabajos}
HISTORIAL=${TRABAJOS_HISTORIAL:-/srv/data/bideplus-historial}
REPO_APP=${TRABAJOS_REPO_APP:-https://github.com/Garridoparrayeray/bizkaibus-renewed}
REPO_MOTOR=${TRABAJOS_REPO_MOTOR:-https://github.com/Garridoparrayeray/bideplus-engine}
MOTOR="$COPIA/bideplus/engine"
# Lo que sale del recalibrado: lo mismo que sube el de GitHub.
DATOS_MOTOR='*/data/pace-factors.json */data/segment-times.json */data/trip-offsets.json */data/block-chains.json'
DATOS_MOTOR+=' */data/segment-drifts.json'
# Los commits del recalibrado van a tu nombre, como los tuyos.
AUTOR_NOMBRE=Garridoparrayeray
AUTOR_CORREO=115729021+Garridoparrayeray@users.noreply.github.com
# El del workflow de GitHub (pace-capture.yml) con «en serverplusa» al final: comparar.py distingue así los dos.
MENSAJE='chore(bideplus): recalibra el ritmo de los buses (factor k, tiempos por tramo, corrección por viaje y vuelta'
MENSAJE+=' anterior del bus) en serverplusa'

log() { echo "[trabajos] $*"; }
falla() { log "ERROR: $*"; exit 1; }
env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }
compose() { docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.trabajos.yml" "$@"; }
dentro() { compose run --rm -T recalibrado "$@"; }

# healthchecks.io (opcional, RECALIBRADO_PING_URL en .env): «start» al empezar y al acabar bien o «fail», con el
# resumen.
avisar() {
  local sUrl sTipo=${1:-} sMensaje=${2:-}
  sUrl=$(env_valor RECALIBRADO_PING_URL)
  [ -n "$sUrl" ] || return 0
  if [ -n "$sTipo" ]; then sUrl="$sUrl/$sTipo"; fi
  curl -fsS -m 10 --retry 2 -o /dev/null --data-raw "$sMensaje" "$sUrl" || true
}

# git con el token de .env en una cabecera, como hace actions/checkout: ni en la orden (se vería en la lista de
# procesos) ni en .git/config. Solo para el motor: la app es pública.
git_motor() {
  local sToken
  sToken=$(env_valor GITHUB_TRABAJOS_TOKEN | tr -d '[:space:]')
  [ -n "$sToken" ] || falla "falta GITHUB_TRABAJOS_TOKEN en $INFRA/.env (README.md, «Captura y recalibrado en casa»)"
  GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0=http.https://github.com/.extraheader \
    GIT_CONFIG_VALUE_0="AUTHORIZATION: basic $(printf 'x-access-token:%s' "$sToken" | base64 -w0)" git "$@"
}

# Los ficheros de datos del motor que hay en la copia, uno por línea.
datos_motor() {
  (
    cd "$MOTOR"
    for sFichero in $DATOS_MOTOR; do
      if [ -f "$sFichero" ]; then echo "$sFichero"; fi
    done
  )
}

preparar() {
  command -v git >/dev/null || falla "falta git (sudo apt install -y git)"
  [ -f "$INFRA/.env" ] || falla "falta $INFRA/.env"
  docker image inspect bideplus-php:8.3 >/dev/null 2>&1 \
    || falla "falta la imagen de la web: cd $INFRA && sudo docker compose build app"
  if [ ! -d "$COPIA/.git" ]; then
    log "copia de la app (master) en $COPIA"
    git clone --quiet --branch master --single-branch "$REPO_APP" "$COPIA"
  fi
  if [ ! -d "$MOTOR/.git" ]; then
    log "motor (main) en $MOTOR"
    git_motor clone --quiet --branch main "$REPO_MOTOR" "$MOTOR"
  fi
  mkdir -p "$HISTORIAL"
  chmod 750 "$HISTORIAL"
  log "imagen de los trabajos"
  compose build --quiet
  log "acumulados de GitHub para empezar"
  dentro /trabajos/semilla.sh
  log "RESULTADO: preparado. Enciende la captura y el recalibrado (README.md, «Captura y recalibrado en casa»)."
}

# Al día con master y main. Si el motor tiene un recalibrado sin subir (falló el push), se rehace sobre main; si choca
# con lo de main, se descarta: esta noche se recalcula.
actualizar_copia() {
  # Con «return»: se llama dentro de un «if», y ahí «set -e» no para nada.
  git -C "$COPIA" pull --quiet --ff-only || return 1
  if ! git_motor -C "$MOTOR" pull --quiet --rebase origin main; then
    log "AVISO: el motor no se puede poner al día sobre main; se deja como main"
    git -C "$MOTOR" rebase --abort 2>/dev/null || true
    git -C "$MOTOR" reset --quiet --hard origin/main
  fi
}

# Lo que ha salido se guarda aparte (registro y comparación con GitHub). Solo lo que ha cambiado esta noche: una red
# sin muestras deja sus ficheros como estaban, y compararlos con GitHub no diría nada.
apartar() {
  local sSalida=$1 sFichero
  while IFS= read -r sFichero; do
    if [ -z "$(git -C "$MOTOR" status --porcelain -- "$sFichero")" ]; then
      continue
    fi
    mkdir -p "$sSalida/$(dirname "$sFichero")"
    cp "$MOTOR/$sFichero" "$sSalida/$sFichero"
  done < <(datos_motor)
}

# Mientras se compara con GitHub, la copia vuelve a ser la de main (la captura mide con lo de GitHub).
restaurar() {
  local sFichero
  while IFS= read -r sFichero; do
    if git -C "$MOTOR" ls-files --error-unmatch -- "$sFichero" >/dev/null 2>&1; then
      git -C "$MOTOR" checkout --quiet -- "$sFichero"
    else
      rm -f -- "${MOTOR:?}/$sFichero"
    fi
  done < <(datos_motor)
}

# Como el paso «Guardar el resultado si ha cambiado» de GitHub: a main y, si avanza sin más, también a planificador.
publicar() {
  local i
  local aFicheros=()
  mapfile -t aFicheros < <(datos_motor)
  if [ "${#aFicheros[@]}" = 0 ] || { git -C "$MOTOR" diff --quiet -- "${aFicheros[@]}" \
    && [ -z "$(git -C "$MOTOR" ls-files --others --exclude-standard -- "${aFicheros[@]}")" ]; }; then
    log "sin cambios en los datos del motor"
    return 0
  fi
  git -C "$MOTOR" add -- "${aFicheros[@]}"
  git -C "$MOTOR" -c user.name="$AUTOR_NOMBRE" -c user.email="$AUTOR_CORREO" commit --quiet -m "$MENSAJE"
  for i in 1 2 3; do
    if git_motor -C "$MOTOR" pull --quiet --rebase origin main \
      && git_motor -C "$MOTOR" push --quiet origin HEAD:main; then
      git_motor -C "$MOTOR" push --quiet origin HEAD:planificador \
        || log "AVISO: planificador tiene cambios que no están en main: no se le suben los datos recalibrados"
      log "subido al motor: $(git -C "$MOTOR" log -1 --format=%h)"
      return 0
    fi
    sleep $((i * 10))
  done
  return 1
}

recalibrar() {
  local sFecha sSalida sRedesAntes sRedesDespues iEstado=0
  sFecha=$(TZ=Europe/Madrid date +%Y%m%d)
  sSalida="$HISTORIAL/recalibrado/$sFecha"
  avisar start
  sRedesAntes=$(git -C "$COPIA" rev-parse HEAD:bideplus/api/Networks)
  if ! actualizar_copia; then
    avisar fail "No se ha podido poner al día la copia de la app o del motor ($COPIA)"
    falla "no se ha podido poner al día la copia"
  fi
  compose run --rm -T -e FECHA="$sFecha" recalibrado || iEstado=$?
  mkdir -p "$sSalida"
  if [ "$iEstado" != 0 ]; then
    echo "el contenedor del recalibrado ha acabado con el código $iEstado" >>"$sSalida/fallos"
  fi
  apartar "$sSalida"
  if [ "$(env_valor TRABAJOS_PUBLICAR)" = 1 ]; then
    publicar || echo "no se ha podido subir el resultado al motor" >>"$sSalida/fallos"
  else
    log "TRABAJOS_PUBLICAR no es 1: el resultado queda en $sSalida para compararlo, sin subir"
    restaurar
  fi
  # Una red nueva (o un feed nuevo) en el registro: la captura la coge al arrancar.
  sRedesDespues=$(git -C "$COPIA" rev-parse HEAD:bideplus/api/Networks)
  if [ "$sRedesAntes" != "$sRedesDespues" ] && [ -n "$(compose ps -q captura 2>/dev/null)" ]; then
    log "ha cambiado el registro de redes: se reinicia la captura"
    compose restart captura >/dev/null
  fi
  if [ -s "$sSalida/fallos" ]; then
    avisar fail "$(cat "$sSalida/fallos")"$'\n\n'"$(head -c 20000 "$sSalida/resumen.md" 2>/dev/null)"
    log "RESULTADO: con fallos: $(paste -sd ';' "$sSalida/fallos")"
    exit 1
  fi
  avisar "" "$(head -c 20000 "$sSalida/resumen.md" 2>/dev/null)"
  log "RESULTADO: bien ($sSalida)"
}

estado() {
  local sFichero iHora iCapturas iAhora sUltimo
  iAhora=$(date +%s)
  echo "== Contenedor de la captura"
  compose ps captura
  echo "== Temporizador del recalibrado"
  systemctl list-timers bideplus-recalibrado.timer --no-pager 2>/dev/null | head -n 2 || true
  echo "== Publicar en GitHub (TRABAJOS_PUBLICAR): $(env_valor TRABAJOS_PUBLICAR)"
  echo "== Disco"
  df -h "$HISTORIAL" | tail -n 1
  du -sh "$HISTORIAL"/capturas "$HISTORIAL"/avisos "$HISTORIAL"/gtfs "$HISTORIAL"/acumulados 2>/dev/null || true
  echo "== Último bloque bueno de cada flujo"
  for sFichero in "$HISTORIAL"/estado/*.ok; do
    [ -f "$sFichero" ] || continue
    read -r iHora iCapturas <"$sFichero"
    printf '%-26s hace %4d min  (%s)\n' "$(basename "$sFichero" .ok)" $(((iAhora - iHora) / 60)) "$iCapturas"
  done
  # Antes del primer recalibrado no existe la carpeta: find falla y, con pipefail, estado acabaría aquí.
  sUltimo=$(find "$HISTORIAL/recalibrado" -mindepth 1 -maxdepth 1 -type d 2>/dev/null | sort | tail -n 1 || true)
  echo "== Último recalibrado: ${sUltimo:-ninguno}"
  if [ -n "$sUltimo" ]; then
    if [ -s "$sUltimo/fallos" ]; then echo "Con fallos:"; cat "$sUltimo/fallos"; else echo "Sin fallos"; fi
  fi
}

comparar() {
  local sDia=${1:-}
  [[ "$sDia" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]] || falla "uso: trabajos.sh comparar AAAA-MM-DD"
  git_motor -C "$MOTOR" fetch --quiet origin main
  dentro python3 /trabajos/comparar.py "$sDia"
}

devolver() {
  local sToken
  sToken=$(env_valor GITHUB_DEVOLVER_TOKEN | tr -d '[:space:]')
  [ -n "$sToken" ] || falla "falta GITHUB_DEVOLVER_TOKEN en $INFRA/.env (ver README.md, «Volver a GitHub»)"
  GH_TOKEN=$sToken compose run --rm -T -e GH_TOKEN recalibrado /trabajos/devolver.sh
}

case "${1:-}" in
  preparar) preparar ;;
  semilla) dentro /trabajos/semilla.sh "${2:-}" ;;
  recalibrar) recalibrar ;;
  estado) estado ;;
  comparar) comparar "${2:-}" ;;
  devolver) devolver ;;
  *)
    echo "uso: $0 preparar|semilla [--forzar]|recalibrar|estado|comparar AAAA-MM-DD|devolver" >&2
    exit 1
    ;;
esac
