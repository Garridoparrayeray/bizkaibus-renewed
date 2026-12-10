# shellcheck shell=bash disable=SC2034,SC2016
# Lo común de los trabajos de serverplusa (captura.sh, recalibrado.sh, semilla.sh…), dentro de su contenedor
# (docker-compose.trabajos.yml). Uso: source "$(dirname "$0")/comun.sh"
#
# Carpetas:
#   RAIZ       copia de la app (master) con el motor (main) en bideplus/engine: /srv/apps/bideplus-trabajos
#   HISTORIAL  lo que se guarda: /historial en el contenedor (/srv/data/bideplus-historial en el servidor)
#     capturas/<red>/<AAAA-MM>/vm-<AAAAMMDD-HHMM>.tar.xz   el directo en bruto, por bloques de una hora (hora de Madrid)
#     avisos/<AAAA-MM>/av-<AAAAMMDD-HHMM>.tar.xz           las incidencias de todas las redes, igual
#     gtfs/<fuente>/<AAAAMMDD-HHMM>.zip                    los horarios, solo cuando cambian
#     acumulados/<red>/*.jsonl                             las muestras del motor, podadas como en GitHub (recalibrado)
#     acumulados/<red>/completo/<AAAA-MM>/*.jsonl(.xz)     las mismas muestras sin podar nunca, por meses
#     recalibrado/<AAAAMMDD>/                              el resumen de cada noche y lo que salió
#     trabajo/ y estado/                                   bloques en curso, cerrojos y la hora del último bloque bueno

RAIZ=${RAIZ:-/srv/apps/bideplus-trabajos}
HISTORIAL=${HISTORIAL:-/historial}
TRABAJO="$HISTORIAL/trabajo"
ESTADO="$HISTORIAL/estado"
ACUMULADOS="$HISTORIAL/acumulados"
AQUI=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
MOTOR=bideplus/engine/bizkaibus/tools
# La versión que sirve la web: sus bases son las de la última reconstrucción de la noche.
BASES_SERVIDAS=${BASES_SERVIDAS:-/srv/apps/bideplus/current/app/data}
# 0 mientras se compara con GitHub (no sube nada); 1 cuando serverplusa es el que captura (GitHub apagado): sube el
# recalibrado al motor y el archivo de cada bloque a las releases del motor, como hacía GitHub.
PUBLICAR=${TRABAJOS_PUBLICAR:-0}
ARCHIVO_REPO=${ARCHIVO_REPO:-Garridoparrayeray/bideplus-engine}
# Un secreto pegado con un salto de línea al final no vale como cabecera HTTP.
TOKEN=$(printf '%s' "${GITHUB_TRABAJOS_TOKEN:-}" | tr -d '[:space:]')
# Los acumulados de cada red con motor (los mismos que la release pace-data de GitHub).
LISTA_ACUMULADOS=(pace-samples.jsonl segment-samples.jsonl coverage-samples.jsonl eta-eval.jsonl chain-samples.jsonl)
if [ ! -f "$RAIZ/bideplus/api/Core/Networks.php" ] || [ ! -d "$RAIZ/bideplus/engine/bizkaibus/tools" ]; then
  echo "No está la copia de la app con el motor en $RAIZ: falta bin/trabajos.sh preparar" >&2
  exit 1
fi
mkdir -p "$TRABAJO" "$ESTADO" "$ACUMULADOS"
cd "$RAIZ" || exit 1

log() {
  echo "$(date +%H:%M:%S) [${FLUJO:-trabajos}] $*"
}

aviso() {
  log "AVISO: $*"
}

# Fecha y hora de Madrid de una hora unix: «20261031-0817».
sello() {
  TZ=Europe/Madrid date -d "@$1" +%Y%m%d-%H%M
}

# Las redes con motor de llegadas y directo de vehículos (las que tienen acumulados de captura.sh), las que tienen un
# motor que aprende de sus capturas en bruto con su propio recalibrar.sh (Renfe), el motor y la base de una red.
redes_con_motor() {
  php -r 'require "bideplus/api/Core/Networks.php";
    foreach (Core\Networks::all() as $s => $a) {
      if (!empty($a["engine"]) && Core\Networks::hasLive($a, "vehicle-monitoring")) { echo $s, " "; }
    }'
}

redes_con_capturas() {
  php -r 'require "bideplus/api/Core/Networks.php";
    foreach (Core\Networks::all() as $s => $a) {
      if (!empty($a["engine"]) && is_file("bideplus/engine/" . $a["engine"] . "/tools/recalibrar.sh")) { echo $s, " "; }
    }'
}

motor_de() {
  php -r 'require "bideplus/api/Core/Networks.php"; echo Core\Networks::get($argv[1])["engine"] ?? "";' "$1"
}

base_de() {
  php -r 'require "bideplus/api/Core/Networks.php"; echo Core\Networks::get($argv[1])["db"];' "$1"
}

# Las bases de la copia apuntan a las de la versión servida: cada noche, las nuevas sin copiar nada. El enlace se
# resuelve al abrir la base, así que un despliegue no deja a nadie con una a medias. No pisa una base que esté en git.
enlazar_bases() {
  local sBase
  mkdir -p bideplus/data
  for sBase in $(php -r 'require "bideplus/api/Core/Networks.php";
    foreach (Core\Networks::all() as $a) { echo $a["db"], " "; }'); do
    if [ -e "bideplus/data/$sBase.sqlite" ] && [ ! -L "bideplus/data/$sBase.sqlite" ]; then
      continue
    fi
    ln -sfn "$BASES_SERVIDAS/$sBase.sqlite" "bideplus/data/$sBase.sqlite"
  done
}

# cerrojo <red> <orden...>: la orden con los acumulados de la red para ella sola (la captura los toca cada hora y el
# recalibrado los copia cada noche).
cerrojo() {
  local sRed=$1
  shift
  mkdir -p "$ACUMULADOS/$sRed"
  (
    flock 9
    "$@"
  ) 9>"$ACUMULADOS/$sRed/.cerrojo"
}

# healthchecks.io: avisar <url> [fail] [mensaje]. Sin URL no hace nada; el mensaje sale en el aviso.
avisar() {
  local sUrl=${1:-} sTipo=${2:-} sMensaje=${3:-}
  [ -n "$sUrl" ] || return 0
  if [ "$sTipo" = fail ]; then
    sUrl="$sUrl/fail"
  elif [ "$sTipo" = start ]; then
    sUrl="$sUrl/start"
  fi
  curl -fsS -m 10 --retry 2 -o /dev/null --data-raw "$sMensaje" "$sUrl" || true
}

# reintentar <veces> <orden...>: repite la orden con esperas crecientes hasta que salga bien.
reintentar() {
  local iVeces=$1 i
  shift
  for ((i = 1; i <= iVeces; i++)); do
    if "$@"; then
      return 0
    fi
    if ((i < iVeces)); then
      sleep $((i * 5))
    fi
  done
  return 1
}
