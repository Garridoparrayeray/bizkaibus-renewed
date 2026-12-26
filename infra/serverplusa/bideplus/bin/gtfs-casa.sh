#!/usr/bin/env bash
# GTFS que solo se pueden bajar desde España: datosabiertos.navarra.es corta las conexiones de GitHub y de la nube. Casa
# los baja y, si han cambiado, los sube tal cual a la release «gtfs-casa» de bizkaibus-renewed, que la reconstrucción usa
# de respaldo (gtfs.fallback_source de la ficha). La lanza bideplus-gtfs-casa.timer dos veces al día.
set -uo pipefail

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
ESTADO=/srv/data/bideplus-gtfs-casa
ETIQUETA=gtfs-casa

env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }

# Red => dirección oficial de su GTFS.
declare -A FUENTES=(
  [navarra]='https://datosabiertos.navarra.es/dataset/ebfb5edd-0cd9-4b31-b0d9-8bc2d25e2493/resource/d3c1c89a-5d4c-4c25-97b5-66da663d3691/download/gtfs.zip'
)

TOKEN=$(env_valor GITHUB_VIGILANCIA_TOKEN)
REPO=$(env_valor GITHUB_VIGILANCIA_REPO)
REPO=${REPO:-Garridoparrayeray/bizkaibus-renewed}
if [ -z "$TOKEN" ]; then
  echo "[gtfs-casa] falta GITHUB_VIGILANCIA_TOKEN en .env: no se sube nada"
  exit 1
fi
API="https://api.github.com/repos/$REPO"
SUBIDAS="https://uploads.github.com/repos/$REPO"
CABECERAS=(-H "Authorization: Bearer $TOKEN" -H 'Accept: application/vnd.github+json' -H 'X-GitHub-Api-Version: 2022-11-28')
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
mkdir -p "$ESTADO"

# Un campo del JSON que llega por la entrada; nada si no llega JSON (por ejemplo, la release aún no existe).
campo() { python3 -c "import json, sys
try:
    d = json.load(sys.stdin)
except ValueError:
    d = {}
print(d.get('$1', '') if isinstance(d, dict) else '')"; }

# El id de un fichero de la release, o nada si no lo tiene. Falla si no se puede leer.
fichero() {
  curl -fsS -m 30 --retry 3 "${CABECERAS[@]}" "$API/releases/$RELEASE/assets?per_page=100" |
    python3 -c "import json, sys; print(next((str(a['id']) for a in json.load(sys.stdin) if a['name'] == sys.argv[1]), ''))" "$1"
}

# El id de la release, creándola la primera vez.
RELEASE=$(curl -fsS -m 30 "${CABECERAS[@]}" "$API/releases/tags/$ETIQUETA" 2>/dev/null | campo id)
if [ -z "$RELEASE" ]; then
  RELEASE=$(curl -fsS -m 30 "${CABECERAS[@]}" -X POST "$API/releases" -d "{\"tag_name\":\"$ETIQUETA\",\"name\":\"GTFS bajados en casa (no es una versión)\",\"prerelease\":true,\"body\":\"GTFS que solo se pueden bajar desde España, tal cual los publica el operador (infra/serverplusa/bideplus/bin/gtfs-casa.sh).\"}" | campo id)
fi
if [ -z "$RELEASE" ]; then
  echo "[gtfs-casa] no se puede leer ni crear la release $ETIQUETA (¿token sin «Contents: write»?)"
  exit 1
fi

CODIGO=0
for RED in "${!FUENTES[@]}"; do
  ZIP="$TMP/$RED.zip"
  if ! curl -fsSL -m 300 --retry 3 --retry-delay 30 -o "$ZIP" "${FUENTES[$RED]}"; then
    echo "[gtfs-casa] $RED: no se puede bajar de su fuente"
    CODIGO=1
    continue
  fi
  if ! python3 -c "import sys, zipfile; n = zipfile.ZipFile(sys.argv[1]).namelist(); sys.exit(0 if {'stops.txt', 'stop_times.txt', 'trips.txt'} <= set(n) else 1)" "$ZIP" 2>/dev/null; then
    echo "[gtfs-casa] $RED: lo bajado no es un GTFS; no se sube"
    CODIGO=1
    continue
  fi
  HUELLA=$(sha256sum "$ZIP" | cut -d' ' -f1)
  if ! VIEJO=$(fichero "$RED.zip") || ! SOBRANTE=$(fichero "$RED.zip.nuevo"); then
    echo "[gtfs-casa] $RED: no se puede leer la release $ETIQUETA"
    CODIGO=1
    continue
  fi
  # Sin cambios solo si además sigue en la release: alguien puede haberlo borrado.
  if [ -n "$VIEJO" ] && [ "$HUELLA" = "$(cat "$ESTADO/$RED.sha256" 2>/dev/null)" ]; then
    echo "[gtfs-casa] $RED: sin cambios"
    continue
  fi
  # Se sube con otro nombre y se cambia al final, como subir_acumulado (.github/scripts/pace-data.sh): si la subida se
  # corta, el de antes sigue ahí.
  if [ -n "$SOBRANTE" ]; then
    curl -fsS -m 30 "${CABECERAS[@]}" -X DELETE "$API/releases/assets/$SOBRANTE" >/dev/null || true
  fi
  NUEVO=$(curl -fsS -m 300 "${CABECERAS[@]}" -H 'Content-Type: application/zip' --data-binary @"$ZIP" \
    "$SUBIDAS/releases/$RELEASE/assets?name=$RED.zip.nuevo" | campo id)
  if [ -z "$NUEVO" ]; then
    echo "[gtfs-casa] $RED: GitHub no ha aceptado la subida"
    CODIGO=1
    continue
  fi
  if [ -n "$VIEJO" ] && ! curl -fsS -m 30 --retry 3 "${CABECERAS[@]}" -X DELETE "$API/releases/assets/$VIEJO" >/dev/null; then
    echo "[gtfs-casa] $RED: subido, pero no se puede quitar el de antes: sigue el de antes"
    CODIGO=1
    continue
  fi
  if curl -fsS -m 30 --retry 5 --retry-all-errors "${CABECERAS[@]}" -X PATCH "$API/releases/assets/$NUEVO" -d "{\"name\":\"$RED.zip\"}" >/dev/null; then
    echo "$HUELLA" > "$ESTADO/$RED.sha256"
    echo "[gtfs-casa] $RED: subido ($(du -h "$ZIP" | cut -f1))"
  else
    echo "[gtfs-casa] $RED: subido como $RED.zip.nuevo, pero no se ha podido cambiar de nombre; se repite en la próxima pasada"
    CODIGO=1
  fi
done
exit "$CODIGO"
