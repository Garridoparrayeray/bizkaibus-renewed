#!/usr/bin/env bash
# Los acumulados de partida de serverplusa: los de GitHub (release pace-data para Bizkaibus, pace-data-<red> para las
# demás redes con motor, en el repositorio de la app, que es público), para que el recalibrado siga con los mismos 120
# días y no empiece de cero. Solo baja los que aún no están en el disco, salvo con --forzar (entonces los de GitHub
# sustituyen a los del disco: solo antes de encender la captura, o se pierde lo capturado en casa). Una copia de lo
# bajado queda, comprimida, en acumulados/<red>/completo/semilla-<AAAAMMDD>.
#
# Uso (dentro del contenedor): semilla.sh [--forzar]
set -uo pipefail

source "$(dirname "$0")/comun.sh"

REPO_APP=${REPO_APP:-Garridoparrayeray/bizkaibus-renewed}
FORZAR=0
if [ "${1:-}" = --forzar ]; then
  FORZAR=1
fi

# bajar <release> <nombre> <destino>: el fichero de la release o, si una subida de GitHub se cortó en medio del cambio,
# su <nombre>.nuevo, que está completo (ver .github/scripts/pace-data.sh). 0 bajado, 2 no está, 1 no ha bajado.
bajar() {
  local sRelease=$1 sNombre=$2 sDestino=$3 sUrl sCodigo sCandidato
  for sCandidato in "$sNombre" "$sNombre.nuevo"; do
    sUrl="https://github.com/$REPO_APP/releases/download/$sRelease/$sCandidato"
    sCodigo=$(curl -sSL -m 900 --retry 3 -o "$sDestino.parcial" -w '%{http_code}' "$sUrl")
    if [ "$sCodigo" = 200 ]; then
      mv "$sDestino.parcial" "$sDestino"
      return 0
    fi
    rm -f -- "$sDestino.parcial"
    if [ "$sCodigo" != 404 ]; then
      aviso "$sRelease/$sCandidato: HTTP $sCodigo"
      return 1
    fi
  done
  return 2
}

enlazar_bases
FALLOS=0
for RED in $(redes_con_motor); do
  RELEASE=pace-data
  if [ "$RED" != bus ]; then
    RELEASE="pace-data-$RED"
  fi
  ACUM="$ACUMULADOS/$RED"
  COPIA="$ACUM/completo/semilla-$(TZ=Europe/Madrid date +%Y%m%d)"
  mkdir -p "$ACUM" "$COPIA"
  for NOMBRE in "${LISTA_ACUMULADOS[@]}" eta-eval-historial.jsonl; do
    if [ -s "$ACUM/$NOMBRE" ] && [ "$FORZAR" != 1 ]; then
      log "$RED: $NOMBRE ya está en el disco; no se toca"
      continue
    fi
    bajar "$RELEASE" "$NOMBRE" "$TRABAJO/$NOMBRE"
    case $? in
      0)
        cerrojo "$RED" mv "$TRABAJO/$NOMBRE" "$ACUM/$NOMBRE"
        xz -T2 -c "$ACUM/$NOMBRE" >"$COPIA/$NOMBRE.xz"
        log "$RED: $NOMBRE de $RELEASE ($(du -h "$ACUM/$NOMBRE" | cut -f1))"
        ;;
      2) log "$RED: $NOMBRE no está en $RELEASE; se empieza de cero" ;;
      *) FALLOS=$((FALLOS + 1)) ;;
    esac
  done
  rmdir "$COPIA" 2>/dev/null
done
if ((FALLOS > 0)); then
  echo "Han fallado $FALLOS descargas: vuelve a lanzarlo antes de encender la captura" >&2
  exit 1
fi
