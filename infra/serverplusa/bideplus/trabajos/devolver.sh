#!/usr/bin/env bash
# Vuelta atrás a GitHub (bin/trabajos.sh devolver): los acumulados podados del disco sustituyen a los de la release de
# cada red con motor (pace-data, pace-data-<red>) en el repositorio de la app, con las funciones de siempre
# (.github/scripts/pace-data.sh: nunca deja la release sin una copia). Así, al volver a encender el workflow «Ritmo de
# los buses», su captura y su recalibrado siguen con lo que capturó casa. Antes, para la captura de casa.
#
# Necesita GH_TOKEN con permiso de escritura en el repositorio de la app (Contents: read and write).
set -uo pipefail

source "$(dirname "$0")/comun.sh"

if [ -z "${GH_TOKEN:-}" ]; then
  echo "Falta GH_TOKEN (GITHUB_DEVOLVER_TOKEN en .env)" >&2
  exit 1
fi
export GITHUB_REPOSITORY=${GITHUB_REPOSITORY:-Garridoparrayeray/bizkaibus-renewed}
FALLOS=0
for RED in $(redes_con_motor); do
  RELEASE=pace-data
  if [ "$RED" != bus ]; then
    RELEASE="pace-data-$RED"
  fi
  export RELEASE
  # shellcheck source=/dev/null
  source .github/scripts/pace-data.sh
  if ! gh release view "$RELEASE" --repo "$REPO_APP" >/dev/null 2>&1; then
    log "$RED: no tiene release $RELEASE en GitHub; nada que devolver"
    continue
  fi
  for NOMBRE in "${LISTA_ACUMULADOS[@]}"; do
    if [ ! -s "$ACUMULADOS/$RED/$NOMBRE" ]; then
      continue
    fi
    cerrojo "$RED" cp "$ACUMULADOS/$RED/$NOMBRE" "$TRABAJO/$NOMBRE"
    if subir_acumulado "$TRABAJO/$NOMBRE"; then
      log "$RED: $NOMBRE a $RELEASE ($(du -h "$TRABAJO/$NOMBRE" | cut -f1))"
    else
      aviso "$RED: no se ha podido subir $NOMBRE a $RELEASE"
      FALLOS=$((FALLOS + 1))
    fi
    rm -f -- "$TRABAJO/$NOMBRE"
  done
done
if ((FALLOS > 0)); then
  echo "Han fallado $FALLOS subidas: vuelve a lanzarlo" >&2
  exit 1
fi
log "RESULTADO: devuelto. Ya puedes volver a encender el workflow «Ritmo de los buses» en GitHub."
