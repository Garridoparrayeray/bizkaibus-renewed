#!/usr/bin/env bash
# El paquete del servidor de casa (infra/serverplusa): lo mismo que se acaba de desplegar en Vercel, con la
# configuración de nginx sacada de vercel.json, a un bucket PRIVADO de R2. Lleva el motor (privado) y Villavesas
# (reservada): nunca a una release ni a nada público sin cifrar. Lo baja infra/serverplusa/bideplus/bin/deploy.sh. La
# copia de la release «casa» (la segunda vía, si casa no llega a R2) va cifrada: paquete-casa-github.sh.
#
# Uso, desde la raíz del repositorio y después de desplegar: bash .github/scripts/paquete-casa.sh [carpeta de salida]
# Sube solo si están R2_CASA_ENDPOINT, R2_CASA_ACCESS_KEY_ID, R2_CASA_SECRET_ACCESS_KEY y R2_CASA_BUCKET; sin ellos
# (o con carpeta de salida, para probar) deja el paquete en la carpeta y no sube nada.
set -euo pipefail

GUARDAR_EN_R2=4
COMMIT=${GITHUB_SHA:-$(git rev-parse HEAD)}
VERSION="$(date -u +%Y%m%d-%H%M%S)-${COMMIT:0:7}"
SALIDA=${1:-${RUNNER_TEMP:-/tmp}/casa}
TRABAJO="$SALIDA/$VERSION"
rm -rf "$TRABAJO"
mkdir -p "$TRABAJO/casa"

# Lo que no sube Vercel (.vercelignore, de git: el despliegue lo borra antes de subir), lo que la función no lee
# (engine/planner, engine/docs) y lo que nunca debe salir: .vercel (con «vercel pull» lleva las claves), .env*, .git.
{
  git show HEAD:bideplus/.vercelignore | sed -e '/^\s*$/d' -e '/^#/d' -e 's#/$##' -e 's#^#./#'
  printf '%s\n' ./.vercel ./.vercelignore ./vercel.json ./README.md ./engine/planner ./engine/docs
} > "$TRABAJO/excluir"

php bideplus/scripts/build-nginx-conf.php --output-dir="$TRABAJO/casa" --commit="$COMMIT"
jq -n --arg version "$VERSION" --arg commit "$COMMIT" --arg hecho "$(date -u +%FT%TZ)" \
  '{version: $version, commit: $commit, built: $hecho}' > "$TRABAJO/casa/version.json"

# En tar, --no-anchored y --anchored valen para los --exclude que van detrás: .git y .env, en cualquier carpeta; lo
# de la lista, solo desde la raíz de la app.
tar -c -f "$TRABAJO/paquete.tar" --wildcards \
  --no-anchored --exclude='.git' --exclude='.env' --exclude='.env.*' --exclude='*.local' \
  --anchored --exclude-from="$TRABAJO/excluir" \
  --transform='s#^\.#app#' -C bideplus .
tar -r -f "$TRABAJO/paquete.tar" -C "$TRABAJO" casa

# Antes de subir, otra vez: nada de claves ni control de versiones dentro, y la app sí.
tar -t -f "$TRABAJO/paquete.tar" > "$TRABAJO/lista"
if grep -E '(^|/)(\.vercel|\.git|\.env[^/]*)(/|$)|\.local$' "$TRABAJO/lista"; then
  echo "::error::El paquete de casa lleva algo que no debe (arriba): no se sube"
  exit 1
fi
grep -qx 'app/api/index.php' "$TRABAJO/lista" || { echo "::error::Al paquete le falta la app"; exit 1; }

zstd -q -T0 -12 --rm "$TRABAJO/paquete.tar" -o "$TRABAJO/$VERSION.tar.zst"
HUELLA=$(sha256sum "$TRABAJO/$VERSION.tar.zst" | cut -d' ' -f1)
BYTES=$(stat -c %s "$TRABAJO/$VERSION.tar.zst")
jq -n --arg version "$VERSION" --arg commit "$COMMIT" --arg file "releases/$VERSION.tar.zst" --arg sha256 "$HUELLA" \
  --argjson bytes "$BYTES" '{version: $version, commit: $commit, file: $file, sha256: $sha256, bytes: $bytes}' \
  > "$TRABAJO/latest.json"
echo "Paquete de casa: $VERSION ($((BYTES / 1048576)) MB)"

if [ -n "${1:-}" ] || [ -z "${R2_CASA_ENDPOINT:-}" ]; then
  echo "Sin subir (sin los secretos R2_CASA_* o con carpeta de salida): queda en $TRABAJO"
  exit 0
fi

# Del endpoint, solo el origen: el panel de R2 lo da también con el bucket detrás (…/bideplus-casa). Y sin espacios ni
# saltos de línea de más, que se cuelan al pegar los secretos.
ENDPOINT=$(printf '%s' "$R2_CASA_ENDPOINT" | tr -d '[:space:]' | sed -E 's#^(https://[^/]+).*#\1#')
BUCKET=$(printf '%s' "$R2_CASA_BUCKET" | tr -d '[:space:]')
export AWS_ACCESS_KEY_ID="${R2_CASA_ACCESS_KEY_ID//[[:space:]]/}" AWS_SECRET_ACCESS_KEY="${R2_CASA_SECRET_ACCESS_KEY//[[:space:]]/}"
export AWS_DEFAULT_REGION=auto AWS_REQUEST_CHECKSUM_CALCULATION=when_required AWS_RESPONSE_CHECKSUM_VALIDATION=when_required
# --only-show-errors va detrás de cp o rm (es de cada orden, no de «aws s3»), y ls no lo admite.
s3() { aws --endpoint-url "$ENDPOINT" s3 "$@"; }
# Primero el paquete y después latest.json: el servidor nunca ve una versión a medio subir.
s3 cp --only-show-errors "$TRABAJO/$VERSION.tar.zst" "s3://$BUCKET/releases/$VERSION.tar.zst"
s3 cp --only-show-errors "$TRABAJO/latest.json" "s3://$BUCKET/latest.json" --content-type application/json
s3 ls "s3://$BUCKET/releases/" | awk '{print $4}' | grep -E '\.tar\.zst$' | sort | head -n "-$GUARDAR_EN_R2" \
  | while read -r VIEJO; do s3 rm --only-show-errors "s3://$BUCKET/releases/$VIEJO"; done
echo "### Paquete de casa subido: $VERSION ($((BYTES / 1048576)) MB)" >> "${GITHUB_STEP_SUMMARY:-/dev/null}"
# En el flujo, el paso siguiente hace con este mismo paquete la copia cifrada de GitHub (paquete-casa-github.sh) y
# luego borra la carpeta.
rm -f "$TRABAJO/excluir" "$TRABAJO/lista"
if [ -n "${GITHUB_OUTPUT:-}" ]; then
  echo "carpeta=$TRABAJO" >> "$GITHUB_OUTPUT"
else
  rm -rf "$TRABAJO"
fi
