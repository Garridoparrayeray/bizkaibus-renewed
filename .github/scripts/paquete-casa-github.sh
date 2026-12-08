#!/usr/bin/env bash
# La segunda vía del servidor de casa: el mismo paquete que paquete-casa.sh acaba de subir a R2, cifrado con age para
# la clave pública del servidor, en la release «casa» de este repositorio, con su ficha casa.json (versión, commit y
# las huellas del cifrado y del paquete). infra/serverplusa/bideplus/bin/deploy.sh la baja sin token cuando no llega a
# R2: los días de partido, los bloqueos de LaLiga tiran las IPs de Cloudflare, y R2 es Cloudflare.
#
# El paquete lleva el motor (privado) y Villavesas (reservada): a la release (pública) solo va cifrado. La clave
# pública viene de la variable del repositorio CASA_AGE_RECIPIENT (no es secreta); la privada solo está en el servidor.
#
# Uso, desde la raíz del repositorio: bash .github/scripts/paquete-casa-github.sh <carpeta>
#   <carpeta>: la que deja paquete-casa.sh, con latest.json y <versión>.tar.zst.
# Necesita age, CASA_AGE_RECIPIENT y (para subir) gh con GH_TOKEN. Con SIN_SUBIR=1 cifra y deja casa.json en la carpeta
# sin tocar GitHub, para probar.
set -euo pipefail

RELEASE=casa
# El paquete de la ficha y el anterior (por si casa está bajando el anterior cuando cambia la ficha).
GUARDAR=2
# GitHub no admite ficheros de release de 2 GiB o más; desde 1,5 GiB, aviso para que dé tiempo a hacer algo.
LIMITE=$((2 * 1024 * 1024 * 1024))
CERCA=$((LIMITE * 3 / 4))
CARPETA=${1:?uso: paquete-casa-github.sh <carpeta de paquete-casa.sh>}

aviso() {
  echo "::warning::$1"
  if [ -n "${RUNNER_TEMP:-}" ]; then
    echo "- $1" >> "$RUNNER_TEMP/avisos.md"
  fi
}

# Sin espacios ni saltos de línea de más, que se cuelan al pegar la variable. Nunca se escribe en el registro.
DESTINATARIO=$(printf '%s' "${CASA_AGE_RECIPIENT:-}" | tr -d '[:space:]')
case "$DESTINATARIO" in
  age1*) ;;
  AGE-SECRET-KEY-*)
    # Las variables (vars.*) no se ocultan en el registro del flujo, que en un repositorio público ve cualquiera.
    echo "::error::CASA_AGE_RECIPIENT tiene la clave PRIVADA de age, no la pública: bórrala de la variable ya, borra el registro de esta ejecución, haz otra pareja de claves en el servidor y pon su clave pública (age1…) (docs/CASA.md, sección 4)"
    exit 1
    ;;
  *)
    echo "::error::CASA_AGE_RECIPIENT no es una clave pública de age (empieza por age1…)"
    exit 1
    ;;
esac
command -v age >/dev/null || { echo "::error::Falta age en el runner"; exit 1; }

VERSION=$(jq -r .version "$CARPETA/latest.json")
COMMIT=$(jq -r .commit "$CARPETA/latest.json")
HUELLA=$(jq -r .sha256 "$CARPETA/latest.json")
PAQUETE="$CARPETA/$VERSION.tar.zst"
CIFRADO="$CARPETA/$VERSION.tar.zst.age"
[[ "$VERSION" =~ ^[0-9]{8}-[0-9]{6}-[0-9a-f]{7}$ ]] || { echo "::error::latest.json trae una versión rara: $VERSION"; exit 1; }
# Exactamente el paquete de R2: si no cuadra con su latest.json, no sale.
echo "$HUELLA  $PAQUETE" | sha256sum -c --quiet - || { echo "::error::El paquete no es el de latest.json"; exit 1; }

age -r "$DESTINATARIO" -o "$CIFRADO" "$PAQUETE"
BYTES=$(stat -c %s "$PAQUETE")
BYTES_AGE=$(stat -c %s "$CIFRADO")
HUELLA_AGE=$(sha256sum "$CIFRADO" | cut -d' ' -f1)
if [ "$BYTES_AGE" -ge "$LIMITE" ]; then
  echo "::error::La copia cifrada del paquete de casa ocupa $((BYTES_AGE / 1048576)) MB y GitHub no admite ficheros de 2 GiB o más en una release: no se sube"
  exit 1
fi
if [ "$BYTES_AGE" -ge "$CERCA" ]; then
  aviso "La copia cifrada del paquete de casa ocupa $((BYTES_AGE / 1048576)) MB: se acerca al límite de 2 GiB de GitHub por fichero de release"
fi
jq -n --arg version "$VERSION" --arg commit "$COMMIT" --arg file "$VERSION.tar.zst.age" \
  --arg sha256_age "$HUELLA_AGE" --argjson bytes_age "$BYTES_AGE" --arg sha256 "$HUELLA" --argjson bytes "$BYTES" \
  '{version: $version, commit: $commit, file: $file, sha256_age: $sha256_age, bytes_age: $bytes_age, sha256: $sha256, bytes: $bytes}' \
  > "$CARPETA/casa.json"
echo "Copia cifrada del paquete de casa: $VERSION ($((BYTES_AGE / 1048576)) MB)"

if [ -n "${SIN_SUBIR:-}" ]; then
  echo "Sin subir (SIN_SUBIR): quedan $CIFRADO y $CARPETA/casa.json"
  exit 0
fi

# reintentar, subir_acumulado (casa.json sin dejar nunca la release sin ficha) y REPO_APP.
# shellcheck source=pace-data.sh
source "$(dirname "$0")/pace-data.sh"

if ! gh release view "$RELEASE" --repo "$REPO_APP" >/dev/null 2>&1; then
  gh release create "$RELEASE" --repo "$REPO_APP" --prerelease --latest=false \
    --title "Paquete cifrado del servidor de casa (no es una versión)" \
    --notes "La versión de la app para el servidor de casa, cifrada con age: solo la abre la clave del servidor. La sustituye cada despliegue de «Rebuild schedule data» y la baja infra/serverplusa/bideplus/bin/deploy.sh cuando no llega a R2."
fi

# Primero el paquete, comprobado en GitHub, y después la ficha: casa nunca ve una ficha de un paquete a medio subir.
reintentar 3 gh release upload "$RELEASE" --repo "$REPO_APP" "$CIFRADO" --clobber
SUBIDO=$(reintentar 3 gh api "repos/$REPO_APP/releases/tags/$RELEASE" \
  --jq ".assets[] | select(.name == \"$VERSION.tar.zst.age\") | .size")
if [ "$SUBIDO" != "$BYTES_AGE" ]; then
  echo "::error::En la release, $VERSION.tar.zst.age ocupa «$SUBIDO» bytes y tendría que ocupar $BYTES_AGE: no se cambia la ficha"
  exit 1
fi
subir_acumulado "$CARPETA/casa.json"

# Fuera los paquetes viejos: quedan los GUARDAR más nuevos (el nombre empieza por la fecha). Si no se puede, la copia
# ya está subida: solo se dice.
if FICHEROS=$(reintentar 3 gh api "repos/$REPO_APP/releases/tags/$RELEASE" --jq '.assets[] | "\(.name) \(.id)"'); then
  awk '$1 ~ /\.tar\.zst\.age$/' <<<"$FICHEROS" | sort | head -n "-$GUARDAR" | while read -r NOMBRE ID; do
    gh api -X DELETE "repos/$REPO_APP/releases/assets/$ID" >/dev/null || echo "No se ha podido borrar $NOMBRE de la release"
  done
else
  echo "No se ha podido leer la release «$RELEASE» para borrar los paquetes viejos"
fi
echo "### Copia cifrada del paquete de casa en la release «$RELEASE»: $VERSION ($((BYTES_AGE / 1048576)) MB)" \
  >> "${GITHUB_STEP_SUMMARY:-/dev/null}"
