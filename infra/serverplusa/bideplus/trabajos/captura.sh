#!/usr/bin/env bash
# Captura continua en serverplusa: el proceso del contenedor «captura» (docker-compose.trabajos.yml). Hace lo mismo que
# el workflow «Ritmo de los buses» de GitHub (.github/scripts/captura-continua.sh), sin sus límites (trabajos de 6 horas
# con huecos entre uno y otro, bajar y subir los acumulados cada hora), y para todas las redes, cada una en su flujo:
#   motor:<red>    con motor y directo SIRI de vehículos (Bizkaibus; Bilbobus y Lurraldebus cuando su feed trae
#                  vehículos), cada 20 s en bloques de una hora de reloj. Por bloque, las muestras de ritmo, de
#                  tramos, de vueltas del bus y de cobertura a los acumulados, y la precisión de las llegadas del
#                  bloque anterior (normal, sin GPS y sin feed), con el siguiente para ver cuándo pasan los buses.
#   directo:<red>  con GTFS-Realtime (Renfe y Renfe LD cada 10 s, las demás cada 30): se guarda cuando cambia.
#   avisos         las incidencias de todas las redes, cada minuto, cuando cambian.
#   gtfs           los horarios de todas las redes, una vez al día; solo se guardan los que han cambiado.
#   vigilar        cada hora, el disco y si Bizkaibus sigue capturando (healthchecks.io).
# Cada bloque acabado se archiva en HISTORIAL (ver comun.sh) y, con TRABAJOS_PUBLICAR=1, en la release mensual del
# motor, como hacía GitHub. Un flujo que se para vuelve a arrancar al minuto, y al arrancar procesa y archiva los
# bloques que quedaron a medias (un reinicio) con lo que tengan.
#
# Variables (del .env del servidor; ver docker-compose.trabajos.yml):
#   BLOQUE_MINUTOS    minutos por bloque; vacío, hasta la siguiente hora en punto (para probar, 2 o 3)
#   CAPTURA_PING_URL  healthchecks.io: un ping por hora; «fail» si el disco pasa de DISCO_AVISO % o Bizkaibus no captura
#   DISCO_AVISO       % de disco ocupado desde el que se avisa (80)
#   GTFS_HORA         hora de Madrid de la descarga diaria de horarios (05:30, después de la reconstrucción de la noche)
#   NAP_API_KEY       clave del Punto de Acceso Nacional, para los horarios que solo están allí (opcional)
#   TRABAJOS_REDES    solo estos flujos, separados por espacios (para probar: «motor:bus directo:renfe avisos gtfs»)
set -uo pipefail

source "$(dirname "${BASH_SOURCE[0]}")/comun.sh"

BLOQUE_MINUTOS=${BLOQUE_MINUTOS:-}
INTERVALO_MOTOR=20
INTERVALO_AVISOS=60
# Bilbobus y Lurraldebus publican su feed vacío casi siempre: se vuelve a mirar cada 10 minutos, como en GitHub.
ESPERA_SIN_VEHICULOS=600
# Un bloque que empezaría a menos de esto de la hora en punto se alarga hasta la siguiente.
BLOQUE_MINIMO_SEGUNDOS=60
DISCO_AVISO=${DISCO_AVISO:-80}
GTFS_HORA=${GTFS_HORA:-05:30}
PING=${CAPTURA_PING_URL:-}
# Sin un bloque bueno de Bizkaibus en este tiempo, el ping de la hora va como «fail».
BUS_SIN_BLOQUE_SEGUNDOS=7200
INICIO=$(date +%s)

# ===== Bloques =====

# Hora unix en que acaba el bloque que empieza ahora: la siguiente hora en punto (o BLOQUE_MINUTOS minutos). Las horas
# en punto de UTC lo son también en Madrid, medianoche incluida: un bloque no cruza de un día a otro.
fin_del_bloque() {
  local iAhora iFin
  iAhora=$(date +%s)
  if [ -n "$BLOQUE_MINUTOS" ]; then
    echo $((iAhora + BLOQUE_MINUTOS * 60))
    return
  fi
  iFin=$(((iAhora / 3600 + 1) * 3600))
  if ((iFin - iAhora < BLOQUE_MINIMO_SEGUNDOS)); then
    iFin=$((iFin + 3600))
  fi
  echo "$iFin"
}

# Uno que ya exista en ese minuto (un reinicio justo al empezar el bloque) no se mezcla: el nuevo va con -2, -3…
nuevo_bloque() {
  local sBase sBloque i=1
  sBase="$TRABAJO/$FLUJO/bloque-$(sello "$(date +%s)")"
  sBloque=$sBase
  while [ -e "$sBloque" ]; do
    i=$((i + 1))
    sBloque="$sBase-$i"
  done
  mkdir -p "$sBloque/capturas"
  echo "$sBloque"
}

capturas_de() {
  find "$1/capturas" -type f | wc -l
}

borrar_bloque() {
  if [[ "$1" == "$TRABAJO"/*/bloque-* ]]; then
    rm -rf -- "$1"
  fi
}

# Un bloque bueno: la hora y sus capturas, para vigilar.
marcar() {
  echo "$(date +%s) $1" >"$ESTADO/$FLUJO.ok"
}

# bucle: los bloques de un flujo uno detrás de otro, sin huecos: en cuanto acaba uno empieza el siguiente, y el acabado
# se procesa mientras tanto. Cada tipo pone arrancar_<tipo> <bloque> <fin> (la captura), terminar_<tipo> <bloque> (lo
# de después) y listo_<tipo> (si hay algo que capturar ahora). Una captura que se para antes de su hora (un fallo de
# PHP, una base que falta) avisa y espera un minuto antes de la siguiente, para no dar vueltas en vacío.
bucle() {
  local sActual="" sTerminado iPid iFin
  local sBloque
  for sBloque in "$TRABAJO/$FLUJO"/bloque-*; do
    if [ -d "$sBloque" ]; then
      log "$(basename "$sBloque") quedó a medias (un reinicio): se procesa con lo que tiene"
      "terminar_$TIPO" "$sBloque"
    fi
  done
  while true; do
    if [ -z "$sActual" ]; then
      until "listo_$TIPO"; do
        sleep "$ESPERA_SIN_VEHICULOS"
      done
      empezar
    fi
    wait "$iPid"
    sTerminado=$sActual
    sActual=""
    if (($(date +%s) < iFin - 5)); then
      aviso "$(basename "$sTerminado") se ha parado antes de tiempo: $(tail -n 2 "$sTerminado/captura.log" 2>/dev/null \
        | tr '\n' ' ')"
      "terminar_$TIPO" "$sTerminado"
      sleep 60
      continue
    fi
    if "listo_$TIPO"; then
      empezar
    fi
    "terminar_$TIPO" "$sTerminado"
    if [ -z "$sActual" ] && [ "$TIPO" = motor ]; then
      # Sin bloque siguiente, el anterior se mide solo con sus capturas.
      evaluar_anterior ""
    fi
  done
}

# Un bloque nuevo en segundo plano (con las variables de bucle).
empezar() {
  iFin=$(fin_del_bloque)
  sActual=$(nuevo_bloque)
  "arrancar_$TIPO" "$sActual" "$iFin" &
  iPid=$!
}

# archivar <bloque> <carpeta> <prefijo> <release> <lo que va dentro...>: un .tar.xz por bloque en
# HISTORIAL/<carpeta>/<AAAA-MM>/ y, con TRABAJOS_PUBLICAR=1, en la release <release>-<AAAA-MM> del motor.
archivar() {
  local sBloque=$1 sCarpeta=$2 sPrefijo=$3 sRelease=$4
  shift 4
  local sNombre sMes sTar sCosa
  local aContenido=()
  sNombre=$(basename "$sBloque")
  sNombre=${sNombre#bloque-}
  sMes="${sNombre:0:4}-${sNombre:4:2}"
  for sCosa in "$@"; do
    if [ -e "$sBloque/$sCosa" ]; then
      aContenido+=("$sCosa")
    fi
  done
  mkdir -p "$HISTORIAL/$sCarpeta/$sMes"
  sTar="$HISTORIAL/$sCarpeta/$sMes/$sPrefijo-$sNombre.tar.xz"
  if ! tar -cJf "$sTar.parcial" -C "$sBloque" "${aContenido[@]}"; then
    aviso "No se ha podido empaquetar $sNombre"
    rm -f -- "$sTar.parcial"
    return 1
  fi
  mv "$sTar.parcial" "$sTar"
  log "archivado $sCarpeta/$sMes/$(basename "$sTar") ($(du -h "$sTar" | cut -f1))"
  subir_archivo "$sTar" "$sRelease-$sMes"
}

subir_archivo() {
  local sTar=$1 sEtiqueta=$2
  if [ "$PUBLICAR" != 1 ] || [ -z "$TOKEN" ]; then
    return 0
  fi
  if ! GH_TOKEN=$TOKEN gh release view "$sEtiqueta" --repo "$ARCHIVO_REPO" >/dev/null 2>&1; then
    GH_TOKEN=$TOKEN gh release create "$sEtiqueta" --repo "$ARCHIVO_REPO" --prerelease \
      --title "Capturas de $RED (${sEtiqueta: -7})" \
      --notes "Copias del directo ($RED) en bloques de una hora (hora de Madrid), con las muestras que se sacaron \
de cada bloque. Las sube serverplusa (infra/serverplusa/bideplus/trabajos); no es una versión." \
      >/dev/null 2>&1
  fi
  if GH_TOKEN=$TOKEN reintentar 3 gh release upload "$sEtiqueta" --repo "$ARCHIVO_REPO" "$sTar" --clobber \
    >/dev/null 2>&1; then
    log "subido a la release $sEtiqueta"
  else
    aviso "No se ha podido subir $(basename "$sTar") a $sEtiqueta; queda en el disco"
  fi
}

# ===== Redes con motor =====

# La release mensual del archivo, con el nombre que ya usaba GitHub: capturas-AAAA-MM para Bizkaibus y
# capturas-<red>-AAAA-MM para las demás.
release_capturas() {
  if [ "$RED" = bus ]; then
    echo capturas
  else
    echo "capturas-$RED"
  fi
}

preparar_acumulados() {
  local sNombre
  mkdir -p "$ACUMULADOS/$RED"
  for sNombre in "${LISTA_ACUMULADOS[@]}"; do
    touch "$ACUMULADOS/$RED/$sNombre"
  done
  # La semilla de tramos es de Bizkaibus: las demás redes empiezan sin ninguno.
  if [ "$RED" = bus ] && [ ! -s "$ACUMULADOS/$RED/segment-samples.jsonl" ]; then
    gunzip -c bideplus/engine/bizkaibus/data/segment-samples-seed.jsonl.gz >"$ACUMULADOS/$RED/segment-samples.jsonl"
  fi
}

arrancar_motor() {
  log "captura $(basename "$1") hasta las $(TZ=Europe/Madrid date -d "@$2" +%H:%M)"
  php "$MOTOR/realtime-backtest.php" capture "$1/capturas" 0 "$INTERVALO_MOTOR" --hasta="$2" --red="$RED" \
    >"$1/captura.log" 2>&1
}

listo_motor() {
  local iVehiculos
  if [ "$RED" = bus ]; then
    return 0
  fi
  iVehiculos=$(php "$MOTOR/realtime-backtest.php" vehicles --red="$RED" 2>/dev/null | tail -n 1)
  [[ "$iVehiculos" =~ ^[0-9]+$ ]] && ((iVehiculos > 0))
}

anadir() {
  cat "$1" >>"$2"
}

# completo <bloque> <fichero del bloque> <acumulado>: lo nuevo del bloque, también al acumulado completo de su mes, que
# no se poda nunca.
completo() {
  local sBloque=$1 sDe=$2 sA=$3 sNombre sMes
  if [ ! -s "$sBloque/$sDe" ]; then
    return 0
  fi
  sNombre=$(basename "$sBloque")
  sMes="${sNombre:7:4}-${sNombre:11:2}"
  mkdir -p "$ACUMULADOS/$RED/completo/$sMes"
  cat "$sBloque/$sDe" >>"$ACUMULADOS/$RED/completo/$sMes/$sA"
}

# Muestras de ritmo, tramos (con las vueltas del bus) y cobertura de un bloque. El motor reescribe el acumulado entero:
# trabaja sobre una copia y, si acaba bien, la copia lo sustituye de una vez (un corte a medias no lo deja cortado). Las
# muestras nuevas quedan también aparte, para el archivo y el acumulado completo.
procesar_muestras() {
  local sBloque=$1 sNombre sAcum="$ACUMULADOS/$RED"
  sNombre=$(basename "$sBloque")
  cp "$sAcum/pace-samples.jsonl" "$sBloque/.ritmo"
  if timeout 900 php "$MOTOR/realtime-backtest.php" samples "$sBloque/capturas" "$sBloque/.ritmo" \
    --nuevas="$sBloque/muestras-ritmo.jsonl" --red="$RED"; then
    mv "$sBloque/.ritmo" "$sAcum/pace-samples.jsonl"
    completo "$sBloque" muestras-ritmo.jsonl pace-samples.jsonl
  else
    aviso "Fallan las muestras de ritmo de $sNombre"
  fi
  cp "$sAcum/segment-samples.jsonl" "$sBloque/.tramos"
  cp "$sAcum/chain-samples.jsonl" "$sBloque/.cadenas"
  if timeout 900 php "$MOTOR/realtime-backtest.php" segment-samples "$sBloque/capturas" "$sBloque/.tramos" \
    --nuevas="$sBloque/muestras-tramos.jsonl" --cadenas="$sBloque/.cadenas" --red="$RED"; then
    mv "$sBloque/.tramos" "$sAcum/segment-samples.jsonl"
    mv "$sBloque/.cadenas" "$sAcum/chain-samples.jsonl"
    completo "$sBloque" muestras-tramos.jsonl segment-samples.jsonl
  else
    aviso "Fallan los tiempos por tramo de $sNombre"
  fi
  rm -f -- "$sBloque/.ritmo" "$sBloque/.tramos" "$sBloque/.cadenas"
  if timeout 600 php "$MOTOR/coverage-samples.php" "$sBloque/capturas" "$sBloque/cobertura.jsonl" 15 --red="$RED"; then
    cerrojo "$RED" anadir "$sBloque/cobertura.jsonl" "$sAcum/coverage-samples.jsonl"
    completo "$sBloque" cobertura.jsonl coverage-samples.jsonl
  else
    aviso "Falla la cobertura de $sNombre"
  fi
}

# Precisión de las llegadas de un bloque. Si el siguiente es del mismo día, sus capturas sirven para ver cuándo pasan
# los buses (solo para eso: las predicciones salen del bloque medido). Va a eta-eval.jsonl, como en GitHub.
evaluar() {
  local sBloque=$1 sSiguiente=$2 sNombre sModo
  local aSeguimiento=()
  sNombre=$(basename "$sBloque")
  if [ -n "$sSiguiente" ] && [ "${sNombre:7:8}" = "$(basename "$sSiguiente" | cut -c8-15)" ]; then
    aSeguimiento=(--seguimiento="$sSiguiente/capturas")
  fi
  log "precisión de las llegadas ($RED), bloque ${sNombre#bloque-} (hora de Madrid):"
  timeout 900 php "$MOTOR/eval-eta.php" "$sBloque/capturas" "${aSeguimiento[@]}" --jsonl="$sBloque/eta-eval.jsonl" \
    --red="$RED" || log "sin datos suficientes"
  for sModo in --sin-gps --sin-feed; do
    timeout 900 php "$MOTOR/eval-eta.php" "$sBloque/capturas" "${aSeguimiento[@]}" "$sModo" \
      --jsonl="$sBloque/eta-eval.jsonl" --red="$RED" >/dev/null || aviso "Falla la medida $sModo de $sNombre"
  done
  if [ -s "$sBloque/eta-eval.jsonl" ]; then
    cerrojo "$RED" anadir "$sBloque/eta-eval.jsonl" "$ACUMULADOS/$RED/eta-eval.jsonl"
    completo "$sBloque" eta-eval.jsonl eta-eval.jsonl
  fi
}

archivar_motor() {
  archivar "$1" "capturas/$RED" vm "$(release_capturas)" \
    capturas muestras-ritmo.jsonl muestras-tramos.jsonl cobertura.jsonl && touch "$1/.archivado"
}

evaluar_anterior() {
  if [ -z "$ANTERIOR" ]; then
    return 0
  fi
  evaluar "$ANTERIOR" "$1"
  if [ -f "$ANTERIOR/.archivado" ] || archivar_motor "$ANTERIOR"; then
    borrar_bloque "$ANTERIOR"
  else
    aviso "$(basename "$ANTERIOR") sigue sin archivar: se queda en $TRABAJO y se reintenta al reiniciar"
  fi
  ANTERIOR=""
}

# Cada paso deja una marca en el bloque: si el contenedor se para a medias, al volver no se repite (las muestras se
# sumarían dos veces).
terminar_motor() {
  local sBloque=$1 iCapturas
  iCapturas=$(capturas_de "$sBloque")
  log "$(basename "$sBloque"): $iCapturas capturas"
  if ((iCapturas == 0)); then
    aviso "$(basename "$sBloque") sin capturas: $(tail -n 3 "$sBloque/captura.log" 2>/dev/null | tr '\n' ' ')"
    borrar_bloque "$sBloque"
    evaluar_anterior ""
    return 0
  fi
  if [ ! -f "$sBloque/.muestras" ]; then
    procesar_muestras "$sBloque"
    touch "$sBloque/.muestras"
  fi
  if [ ! -f "$sBloque/.archivado" ]; then
    archivar_motor "$sBloque" || true
  fi
  evaluar_anterior "$sBloque"
  ANTERIOR=$sBloque
  marcar "$iCapturas"
}

# ===== Directo sin motor e incidencias: solo se guardan =====

arrancar_directo() {
  php "$AQUI/directo.php" directo "$1/capturas" --red="$RED" --hasta="$2" --intervalo="$INTERVALO" \
    >"$1/captura.log" 2>&1
}

arrancar_avisos() {
  php "$AQUI/directo.php" avisos "$1/capturas" --hasta="$2" --intervalo="$INTERVALO_AVISOS" >"$1/captura.log" 2>&1
}

listo_directo() {
  return 0
}

listo_avisos() {
  return 0
}

# De noche muchas redes no traen nada: un bloque vacío no es un fallo.
terminar_directo() {
  local sBloque=$1 iCapturas
  iCapturas=$(capturas_de "$sBloque")
  if ((iCapturas > 0)); then
    # Sin archivar (disco lleno) no se borra: se queda y se reintenta al reiniciar.
    archivar "$sBloque" "capturas/$RED" vm "$(release_capturas)" capturas || return 0
    marcar "$iCapturas"
  fi
  borrar_bloque "$sBloque"
}

terminar_avisos() {
  local sBloque=$1 iCapturas
  iCapturas=$(capturas_de "$sBloque")
  if ((iCapturas > 0)); then
    archivar "$sBloque" avisos av avisos capturas || return 0
    marcar "$iCapturas"
  fi
  borrar_bloque "$sBloque"
}

# ===== Horarios =====

# Segundos hasta la próxima vez que en Madrid sean las <HH:MM>.
segundos_hasta() {
  local iAhora iHora
  iAhora=$(date +%s)
  iHora=$(TZ=Europe/Madrid date -d "today $1" +%s)
  if ((iHora <= iAhora)); then
    iHora=$(TZ=Europe/Madrid date -d "tomorrow $1" +%s)
  fi
  echo $((iHora - iAhora))
}

# Un GTFS es un zip: una página de error con código 200 no cuenta.
bajar_gtfs() {
  local sUrl=$1 sDestino=$2
  local aCabecera=()
  if [ -n "${NAP_API_KEY:-}" ] && [[ "$sUrl" == *nap.transportes.gob.es* ]]; then
    # La clave en un fichero, no en la orden (se vería en la lista de procesos).
    (umask 077 && printf 'ApiKey: %s\n' "$NAP_API_KEY" >"$TRABAJO/.nap")
    aCabecera=(-H "@$TRABAJO/.nap")
  fi
  curl -fsSL -m 900 --retry 2 -A 'BizkaibusMetroApp/1.0' "${aCabecera[@]}" -o "$sDestino" "$sUrl" 2>/dev/null \
    && [ "$(head -c 2 "$sDestino")" = PK ]
}

descargar_gtfs() {
  local sNombre sUrl sRespaldo sTemporal sHuella sCarpeta iNuevos=0 iFallos=0
  mkdir -p "$TRABAJO/gtfs"
  while IFS=$'\t' read -r sNombre sUrl sRespaldo; do
    sTemporal="$TRABAJO/gtfs/$sNombre.zip"
    if ! bajar_gtfs "$sUrl" "$sTemporal" && ! { [ "$sRespaldo" != - ] && bajar_gtfs "$sRespaldo" "$sTemporal"; }; then
      aviso "No se han podido bajar los horarios de $sNombre"
      iFallos=$((iFallos + 1))
      rm -f -- "$sTemporal"
      continue
    fi
    sHuella=$(sha256sum "$sTemporal" | cut -c1-64)
    sCarpeta="$HISTORIAL/gtfs/$sNombre"
    if [ "$sHuella" = "$(cat "$sCarpeta/ultimo.sha256" 2>/dev/null)" ]; then
      rm -f -- "$sTemporal"
      continue
    fi
    mkdir -p "$sCarpeta"
    mv "$sTemporal" "$sCarpeta/$(sello "$(date +%s)").zip"
    echo "$sHuella" >"$sCarpeta/ultimo.sha256"
    iNuevos=$((iNuevos + 1))
  done < <(php "$AQUI/redes.php" gtfs)
  rm -f -- "$TRABAJO/.nap"
  log "horarios: $iNuevos nuevos o cambiados, $iFallos sin bajar"
  marcar "$iNuevos"
}

# Una vez al día: al arrancar si hoy no se ha hecho, y luego cada día a GTFS_HORA.
flujo_gtfs() {
  local sHoy
  while true; do
    sHoy=$(TZ=Europe/Madrid date +%F)
    if [ "$(cat "$ESTADO/gtfs.dia" 2>/dev/null)" != "$sHoy" ]; then
      descargar_gtfs
      echo "$sHoy" >"$ESTADO/gtfs.dia"
    fi
    sleep "$(segundos_hasta "$GTFS_HORA")"
  done
}

# ===== Vigilancia =====

vigilar_una_vez() {
  local iAhora iUso sFichero iHora iCapturas iBus sMensaje sTipo=""
  iAhora=$(date +%s)
  iUso=$(df -P "$HISTORIAL" | awk 'NR == 2 { sub("%", "", $5); print $5 }')
  sMensaje="Disco de los trabajos: $iUso % ocupado, $(df -hP "$HISTORIAL" | awk 'NR == 2 { print $4 }') libres"$'\n'
  if ((iUso >= DISCO_AVISO)); then
    sTipo=fail
    sMensaje+="AVISO: el disco pasa del $DISCO_AVISO %"$'\n'
  fi
  for sFichero in "$ESTADO"/*.ok; do
    if [ -f "$sFichero" ]; then
      read -r iHora iCapturas <"$sFichero"
      sMensaje+="$(basename "$sFichero" .ok): último bloque hace $(((iAhora - iHora) / 60)) min ($iCapturas)"$'\n'
    fi
  done
  if [[ " $FLUJOS " == *" motor:bus "* ]]; then
    iBus=$INICIO
    if [ -f "$ESTADO/motor-bus.ok" ]; then
      read -r iBus iCapturas <"$ESTADO/motor-bus.ok"
    fi
    if ((iAhora - iBus > BUS_SIN_BLOQUE_SEGUNDOS)); then
      sTipo=fail
      sMensaje+="AVISO: Bizkaibus lleva más de $((BUS_SIN_BLOQUE_SEGUNDOS / 3600)) horas sin un bloque bueno"$'\n'
    fi
  fi
  printf '%s' "$sMensaje" | while IFS= read -r sLinea; do log "$sLinea"; done
  avisar "$PING" "$sTipo" "$sMensaje"
}

flujo_vigilar() {
  sleep 300
  while true; do
    vigilar_una_vez
    sleep 3600
  done
}

# ===== Arranque =====

# lanzar <flujo>: en segundo plano y para siempre; si se para, otra vez al minuto.
lanzar() {
  local sFlujo=$1
  (
    TIPO=${sFlujo%%:*}
    RED=${sFlujo#*:}
    FLUJO=${sFlujo/:/-}
    INTERVALO=${INTERVALOS[$RED]:-30}
    ANTERIOR=""
    while true; do
      case "$TIPO" in
        motor)
          preparar_acumulados
          bucle
          ;;
        directo | avisos) bucle ;;
        gtfs) flujo_gtfs ;;
        vigilar) flujo_vigilar ;;
        *)
          aviso "flujo desconocido: $sFlujo"
          exit 1
          ;;
      esac
      aviso "se ha parado; vuelve a arrancar en un minuto"
      sleep 60
    done
  ) &
}

declare -A INTERVALOS=()
FLUJOS=""

main() {
  local sRed iSegundos sFlujo sTodos=""
  local aFlujos=()
  while IFS=$'\t' read -r sRed; do
    sTodos+=" motor:$sRed"
  done < <(php "$AQUI/redes.php" motor)
  while IFS=$'\t' read -r sRed iSegundos; do
    sTodos+=" directo:$sRed"
    INTERVALOS[$sRed]=$iSegundos
  done < <(php "$AQUI/redes.php" directo)
  sTodos+=" avisos gtfs vigilar"
  read -ra aFlujos <<<"${TRABAJOS_REDES:-$sTodos}"
  FLUJOS="${aFlujos[*]}"
  # Al parar el contenedor: fuera todos los flujos y sus capturas (lo que quede a medias se procesa al volver).
  trap 'trap - TERM INT; log "parando"; kill 0; exit 0' TERM INT
  log "flujos: $FLUJOS (publicar: $PUBLICAR)"
  for sFlujo in "${aFlujos[@]}"; do
    lanzar "$sFlujo"
  done
  wait
}

# Cargado con «source» (pruebas), solo las funciones.
if [ "${BASH_SOURCE[0]}" = "$0" ]; then
  main
fi
