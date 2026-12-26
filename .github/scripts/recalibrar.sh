#!/usr/bin/env bash
# Recalibrado diario del workflow «Ritmo de los buses»: para cada red con motor, con las muestras acumuladas en su
# release (pace-data para Bizkaibus, pace-data-<red> para las demás), recalcula el factor de ritmo, los tiempos por tramo,
# la corrección por viaje y, en Bizkaibus, las líneas donde se usa la vuelta anterior del bus, y los deja en la carpeta
# de datos de su motor (bideplus/engine/<motor>/data). Una red sin muestras todavía (su feed no ha traído vehículos) se
# salta.
#
# Variables:
#   REDES    redes a recalibrar, separadas por espacios (por defecto, todas las que tienen motor)
#   RELEASE  release de pruebas en vez de la de cada red (solo con una red)
#   MOTOR_TOKEN  token con lectura del repositorio del algoritmo, para las redes que aprenden de sus capturas en bruto
set -uo pipefail

MOTOR=bideplus/engine/bizkaibus/tools
RESUMEN=${GITHUB_STEP_SUMMARY:-/dev/null}
# Los pasos que fallan, para que el flujo acabe en rojo después de guardar lo que sí ha salido (ver pace-capture.yml).
FALLOS=${RECALIBRADO_FALLOS:-/dev/null}

# Un paso del recalibrado. Si falla, los demás siguen, pero queda un aviso en el flujo y en el resumen y el flujo acaba
# en rojo: desde el 21-11 calibrate-trips se quedaba sin memoria y trip-offsets.json dejó de rehacerse sin que se viera.
# Con --resumen, lo que imprime va también al resumen.
paso() {
  local NOMBRE=$1 RESUMIR=0 SALIDA ESTADO
  shift
  if [ "$1" = --resumen ]; then
    RESUMIR=1
    shift
  fi
  SALIDA=$(mktemp)
  "$@" > "$SALIDA"
  ESTADO=$?
  cat "$SALIDA"
  if [ "$RESUMIR" = 1 ]; then
    cat "$SALIDA" >> "$RESUMEN"
  fi
  rm -f "$SALIDA"
  if [ "$ESTADO" != 0 ]; then
    echo "::warning::$RED: $NOMBRE ha fallado (código $ESTADO); sus datos se quedan como estaban"
    echo "**$NOMBRE ha fallado** (código $ESTADO): sus datos se quedan como estaban" >> "$RESUMEN"
    echo "$RED: $NOMBRE" >> "$FALLOS"
  fi
}

RELEASE_PRUEBA=${RELEASE:-}
if [ -z "${REDES:-}" ]; then
  REDES=$(php -r 'require "bideplus/api/Core/Networks.php"; foreach (Core\Networks::all() as $s => $a) { if (!empty($a["engine"])) { echo $s, " "; } }')
fi

for RED in $REDES; do
  # Un motor con su propio recalibrado (Renfe aprende de sus capturas en bruto, archivadas en el repositorio del
  # algoritmo, no de muestras acumuladas): su script, con la base del día o, si no se construye, la de producción.
  MOTOR_RED=$(php -r 'require "bideplus/api/Core/Networks.php"; echo Core\Networks::get($argv[1])["engine"] ?? "";' "$RED")
  if [ -f "bideplus/engine/$MOTOR_RED/tools/recalibrar.sh" ]; then
    DB=$(php -r 'require "bideplus/api/Core/Networks.php"; echo Core\Networks::get($argv[1])["db"];' "$RED")
    echo "## $RED (capturas)" | tee -a "$RESUMEN"
    if php bideplus/scripts/build-database.php --network="$RED" --output="$RUNNER_TEMP/$DB.sqlite" && [ -s "$RUNNER_TEMP/$DB.sqlite" ]; then
      mv "$RUNNER_TEMP/$DB.sqlite" "bideplus/data/$DB.sqlite"
    elif [ ! -s "bideplus/data/$DB.sqlite" ] && ! php bideplus/scripts/fetch-databases.php --red="$RED"; then
      echo "Sin base de $RED: no se recalibra" | tee -a "$RESUMEN"
      echo "$RED: sin base" >> "$FALLOS"
      continue
    fi
    # El secreto puede llevar un salto de línea al final, y gh lo rechaza en la cabecera Authorization: fuera.
    TOKEN_MOTOR=$(printf '%s' "${MOTOR_TOKEN:-${GH_TOKEN:-}}" | tr -d '[:space:]')
    paso "los desvíos por tramo" --resumen env GH_TOKEN="$TOKEN_MOTOR" \
      bash "bideplus/engine/$MOTOR_RED/tools/recalibrar.sh" "bideplus/data/$DB.sqlite"
    continue
  fi
  RELEASE=pace-data
  if [ "$RED" != bus ]; then
    RELEASE="pace-data-$RED"
  fi
  if [ -n "$RELEASE_PRUEBA" ] && [ "$RELEASE_PRUEBA" != pace-data ]; then
    RELEASE=$RELEASE_PRUEBA
  fi
  export RELEASE
  source .github/scripts/pace-data.sh
  DB=$(php -r 'require "bideplus/api/Core/Networks.php"; echo Core\Networks::get($argv[1])["db"];' "$RED")
  DATOS="$RUNNER_TEMP/muestras-$RED"
  mkdir -p "$DATOS"
  echo "## $RED ($RELEASE)" | tee -a "$RESUMEN"

  if ! gh release view "$RELEASE" --repo "$REPO_APP" >/dev/null 2>&1; then
    echo "Sin release de muestras todavía: no se recalibra" | tee -a "$RESUMEN"
    continue
  fi
  # 2: la release aún no lo tiene. 1: lo tiene pero no baja, y sin él no se recalibra: con la semilla antigua o a medias
  # saldrían tiempos peores que los de ayer, y en verde.
  RITMO=0
  descargar_acumulado pace-samples.jsonl "$DATOS" || RITMO=$?
  TRAMOS=0
  descargar_acumulado segment-samples.jsonl "$DATOS" || TRAMOS=$?
  if [ "$RITMO" = 1 ] || [ "$TRAMOS" = 1 ]; then
    echo "::warning::No se han podido bajar las muestras de $RED: no se recalibra"
    echo "No se han podido bajar las muestras: no se recalibra (siguen los tiempos de ayer)" | tee -a "$RESUMEN"
    echo "$RED: no se han podido bajar sus muestras" >> "$FALLOS"
    continue
  fi
  if [ "$TRAMOS" = 2 ] && [ "$RED" = bus ]; then
    gunzip -c bideplus/engine/bizkaibus/data/segment-samples-seed.jsonl.gz > "$DATOS/segment-samples.jsonl"
  fi
  descargar_acumulado eta-eval.jsonl "$DATOS" || echo "Todavia no hay medidas de precision"
  descargar_acumulado chain-samples.jsonl "$DATOS" || echo "Todavia no hay vueltas de bus"
  descargar_acumulado eta-eval-historial.jsonl "$DATOS" || echo "Todavia no hay historial de precision"
  if [ ! -s "$DATOS/pace-samples.jsonl" ] && [ ! -s "$DATOS/segment-samples.jsonl" ]; then
    echo "Sin muestras: no se recalibra" | tee -a "$RESUMEN"
    continue
  fi

  # Con la base del día están todos los viajes de las muestras recientes; si no se puede construir, la de producción.
  if php bideplus/scripts/build-database.php --network="$RED" --output="$RUNNER_TEMP/$DB.sqlite" && [ -s "$RUNNER_TEMP/$DB.sqlite" ]; then
    mv "$RUNNER_TEMP/$DB.sqlite" "bideplus/data/$DB.sqlite"
  elif [ ! -s "bideplus/data/$DB.sqlite" ]; then
    if ! php bideplus/scripts/fetch-databases.php --red="$RED"; then
      echo "Sin base de $RED: no se recalibra" | tee -a "$RESUMEN"
      echo "$RED: sin base" >> "$FALLOS"
      continue
    fi
  fi

  if [ -s "$DATOS/pace-samples.jsonl" ]; then
    paso "el factor de ritmo" php "$MOTOR/realtime-backtest.php" calibrate "$DATOS/pace-samples.jsonl" \
      --write --red="$RED"
  fi
  if [ -s "$DATOS/segment-samples.jsonl" ]; then
    paso "los tiempos por tramo" php "$MOTOR/realtime-backtest.php" calibrate-segments "$DATOS/segment-samples.jsonl" \
      --write --red="$RED"
    # Después de los tramos: se mide contra ellos. Su prueba en los últimos 7 días va al resumen.
    paso "la corrección por viaje" --resumen php "$MOTOR/realtime-backtest.php" calibrate-trips \
      "$DATOS/segment-samples.jsonl" --write --red="$RED"
  fi
  # La vuelta anterior del bus: qué líneas cumplen el plan del operador (solo Bizkaibus lo publica en sus viajes).
  if [ "$RED" = bus ] && [ -s "$DATOS/chain-samples.jsonl" ]; then
    paso "la vuelta anterior del bus" --resumen php "$MOTOR/realtime-backtest.php" calibrate-chains \
      "$DATOS/chain-samples.jsonl" --write --red="$RED"
  fi

  if [ -s "$DATOS/eta-eval.jsonl" ]; then
    HISTORIAL=()
    if [ -f "$DATOS/eta-eval-historial.jsonl" ]; then
      HISTORIAL=(--historial="$DATOS/eta-eval-historial.jsonl")
    fi
    paso "el informe de precisión" --resumen python3 bideplus/engine/bizkaibus/tools/eta-report.py \
      "$DATOS/eta-eval.jsonl" "${HISTORIAL[@]}"
  fi
done
