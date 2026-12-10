#!/usr/bin/env bash
# Recalibrado de cada noche en serverplusa, dentro del contenedor «recalibrado» (lo lanza bin/trabajos.sh recalibrar
# desde bideplus-recalibrado.timer). Los mismos pasos que .github/scripts/recalibrar.sh, con su paso() y sus avisos,
# pero con los acumulados del disco (los de captura.sh) y las bases de la versión que sirve la web, sin bajar ni
# construir nada. Lo que sale queda en bideplus/engine/<motor>/data de la copia; trabajos.sh lo sube al motor o lo
# aparta para compararlo con GitHub (TRABAJOS_PUBLICAR).
#
# De paso, una vez al día: poda la cobertura y la precisión a los mismos días que el motor (podar-acumulado.py, como
# la captura de GitHub), pasa las vueltas del bus de ayer al acumulado completo (esas no tienen «solo las nuevas») y
# comprime con xz los meses acabados del acumulado completo.
#
# Renfe aprende de sus capturas en bruto, no de acumulados: las de los últimos DIAS_CAPTURAS días del archivo de casa,
# descomprimidas, van a su propio recalibrar.sh (engine/renfe/tools), el mismo que usa GitHub.
#
# Variables:
#   REDES   redes a recalibrar, separadas por espacios (por defecto, todas las que tienen motor)
#   FECHA   carpeta del resultado en HISTORIAL/recalibrado (hoy, AAAAMMDD, por defecto)
#   DIAS_CAPTURAS  días de capturas para los motores que aprenden de ellas (28, como en GitHub)
set -uo pipefail

source "$(dirname "$0")/comun.sh"

FECHA=${FECHA:-$(TZ=Europe/Madrid date +%Y%m%d)}
DIAS_CAPTURAS=${DIAS_CAPTURAS:-28}
SALIDA="$HISTORIAL/recalibrado/$FECHA"
RESUMEN="$SALIDA/resumen.md"
# Los pasos que fallan: trabajos.sh manda entonces el aviso de healthchecks como «fail».
FALLOS="$SALIDA/fallos"
mkdir -p "$SALIDA"
: >"$FALLOS"
: >"$RESUMEN"

# Un paso del recalibrado (el mismo que en recalibrar.sh). Si falla, los demás siguen, pero queda el aviso en el
# registro, en el resumen y en FALLOS. Con --resumen, lo que imprime va también al resumen.
paso() {
  local NOMBRE=$1 RESUMIR=0 SALIDA_PASO ESTADO
  shift
  if [ "$1" = --resumen ]; then
    RESUMIR=1
    shift
  fi
  SALIDA_PASO=$(mktemp)
  "$@" >"$SALIDA_PASO"
  ESTADO=$?
  cat "$SALIDA_PASO"
  if [ "$RESUMIR" = 1 ]; then
    cat "$SALIDA_PASO" >>"$RESUMEN"
  fi
  rm -f "$SALIDA_PASO"
  if [ "$ESTADO" != 0 ]; then
    aviso "$RED: $NOMBRE ha fallado (código $ESTADO); sus datos se quedan como estaban"
    echo "**$NOMBRE ha fallado** (código $ESTADO): sus datos se quedan como estaban" >>"$RESUMEN"
    echo "$RED: $NOMBRE" >>"$FALLOS"
  fi
}

RETENCION_DIAS=$(sed -nE 's/^const SAMPLES_RETENTION_DAYS = ([0-9]+);.*/\1/p' "$MOTOR/realtime-backtest.php")

# Cobertura y precisión: el motor no las poda, la captura sí (cada línea lleva su día en «date» o en «fecha»).
podar() {
  local sFichero=$1
  if [ ! -s "$sFichero" ] || [ -z "$RETENCION_DIAS" ]; then
    return 0
  fi
  python3 .github/scripts/podar-acumulado.py "$sFichero" "$RETENCION_DIAS" \
    || aviso "No se ha podido podar $(basename "$sFichero")"
}

# Con el acumulado para él solo: poda lo que la captura no poda y lo copia todo a la carpeta del recalibrado.
copiar_acumulados() {
  local sAcum=$1 sDatos=$2 sNombre
  podar "$sAcum/coverage-samples.jsonl"
  podar "$sAcum/eta-eval.jsonl"
  for sNombre in "${LISTA_ACUMULADOS[@]}" eta-eval-historial.jsonl; do
    if [ -f "$sAcum/$sNombre" ]; then
      cp "$sAcum/$sNombre" "$sDatos/$sNombre"
    fi
  done
}

# Las vueltas del bus de ayer, al acumulado completo de su mes (el motor solo guarda las de 28 días).
cadenas_de_ayer() {
  local sAcum=$1 sAyer sMes
  sAyer=$(TZ=Europe/Madrid date -d yesterday +%F)
  sMes=${sAyer:0:7}
  if [ ! -s "$sAcum/chain-samples.jsonl" ] || [ -f "$sAcum/completo/.cadenas-$sAyer" ]; then
    return 0
  fi
  mkdir -p "$sAcum/completo/$sMes"
  grep -F "\"date\":\"$sAyer\"" "$sAcum/chain-samples.jsonl" >>"$sAcum/completo/$sMes/chain-samples.jsonl"
  touch "$sAcum/completo/.cadenas-$sAyer"
  find "$sAcum/completo" -maxdepth 1 -name '.cadenas-*' -mtime +40 -delete
}

# Los meses acabados del acumulado completo, con xz (lo que llegue tarde a un mes ya comprimido se le añade: xz lee
# varios trozos seguidos como uno).
comprimir_meses() {
  local sAcum=$1 sEsteMes sFichero sMes
  sEsteMes=$(TZ=Europe/Madrid date +%Y-%m)
  for sFichero in "$sAcum"/completo/*/*.jsonl; do
    [ -f "$sFichero" ] || continue
    sMes=$(basename "$(dirname "$sFichero")")
    if [[ "$sMes" < "$sEsteMes" ]]; then
      if [ -f "$sFichero.xz" ]; then
        xz -T2 -c "$sFichero" >>"$sFichero.xz" && rm -f -- "$sFichero"
      else
        xz -T2 "$sFichero"
      fi
    fi
  done
}

# Un motor que aprende de sus capturas en bruto (Renfe): las del archivo de casa de los últimos DIAS_CAPTURAS días,
# descomprimidas, a su recalibrar.sh con CAPTURAS (así no baja nada). Si falla, sus datos se quedan como estaban.
recalibrar_capturas() {
  local sMotor sDb sCapturas sDesde sTar sDia
  sMotor=$(motor_de "$RED")
  sDb=$(base_de "$RED")
  if [ ! -s "bideplus/data/$sDb.sqlite" ]; then
    echo "Sin la base de $RED en la versión servida ($BASES_SERVIDAS): no se recalibra" | tee -a "$RESUMEN"
    echo "$RED: sin base" >>"$FALLOS"
    return 0
  fi
  sCapturas="$TRABAJO/capturas-$RED"
  rm -rf -- "$sCapturas"
  mkdir -p "$sCapturas"
  sDesde=$(TZ=Europe/Madrid date -d "$DIAS_CAPTURAS days ago" +%Y%m%d)
  for sTar in "$HISTORIAL/capturas/$RED"/*/vm-*.tar.xz; do
    [ -f "$sTar" ] || continue
    sDia=$(basename "$sTar" | sed -nE 's/^vm-([0-9]{8})-[0-9]{4}\.tar\.xz$/\1/p')
    if [ -n "$sDia" ] && [ "$sDia" -ge "$sDesde" ]; then
      tar -xJf "$sTar" -C "$sCapturas" --no-same-owner || aviso "$RED: no se ha podido abrir $(basename "$sTar")"
    fi
  done
  if [ -z "$(find "$sCapturas" -name '*.pb' -print -quit)" ]; then
    echo "Sin capturas todavía: no se recalibra" | tee -a "$RESUMEN"
  else
    paso "los desvíos por tramo" --resumen env CAPTURAS="$sCapturas" \
      bash "bideplus/engine/$sMotor/tools/recalibrar.sh" "bideplus/data/$sDb.sqlite" "$DIAS_CAPTURAS"
  fi
  rm -rf -- "$sCapturas"
}

enlazar_bases
if [ -z "${REDES:-}" ]; then
  REDES="$(redes_con_motor) $(redes_con_capturas)"
fi
CON_CAPTURAS=" $(redes_con_capturas) "

for RED in $REDES; do
  if [[ "$CON_CAPTURAS" == *" $RED "* ]]; then
    echo "## $RED (capturas)" | tee -a "$RESUMEN"
    recalibrar_capturas
    continue
  fi
  ACUM="$ACUMULADOS/$RED"
  DATOS="$TRABAJO/recalibrado-$RED"
  echo "## $RED" | tee -a "$RESUMEN"
  if [ ! -d "$ACUM" ]; then
    echo "Sin acumulados todavía: no se recalibra" | tee -a "$RESUMEN"
    continue
  fi
  rm -rf -- "$DATOS"
  mkdir -p "$DATOS"
  cerrojo "$RED" copiar_acumulados "$ACUM" "$DATOS"
  cadenas_de_ayer "$ACUM"
  comprimir_meses "$ACUM"
  if [ ! -s "$DATOS/pace-samples.jsonl" ] && [ ! -s "$DATOS/segment-samples.jsonl" ]; then
    echo "Sin muestras: no se recalibra" | tee -a "$RESUMEN"
    rm -rf -- "$DATOS"
    continue
  fi
  DB=$(base_de "$RED")
  if [ ! -s "bideplus/data/$DB.sqlite" ]; then
    echo "Sin la base de $RED en la versión servida ($BASES_SERVIDAS): no se recalibra" | tee -a "$RESUMEN"
    echo "$RED: sin base" >>"$FALLOS"
    rm -rf -- "$DATOS"
    continue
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
    HISTORIAL_ETA=()
    if [ -s "$DATOS/eta-eval-historial.jsonl" ]; then
      HISTORIAL_ETA=(--historial="$DATOS/eta-eval-historial.jsonl")
    fi
    paso "el informe de precisión" --resumen python3 bideplus/engine/bizkaibus/tools/eta-report.py \
      "$DATOS/eta-eval.jsonl" "${HISTORIAL_ETA[@]}"
  fi
  rm -rf -- "$DATOS"
done
