#!/usr/bin/env bash
# El vigilante de la red del portátil. Si deja de llegar al router (el router se ha reiniciado de madrugada y el Wi-Fi
# no se ha vuelto a conectar solo, o la tarjeta se ha quedado colgada), reconecta la red él solo. Lo lanza
# red-vigilante.timer cada minuto.
#
#   red-vigilante.sh            una pasada
#   red-vigilante.sh estado     qué ve ahora, sin tocar nada
#
# Qué hace en cada pasada:
#   - Llega a internet: nada.
#   - Llega al router pero no a internet: es la conexión de la operadora; reconectar aquí no lo arreglaría, así que
#     solo lo apunta.
#   - No llega ni al router (o no tiene dirección): cuenta un fallo. A los RED_FALLOS seguidos (3: unos 3 minutos)
#     reconecta la tarjeta; si a los RED_FALLOS_DURO (10) sigue igual, la apaga y la enciende; y si a los
#     RED_FALLOS_REINICIO (30: media hora) sigue sin red, reinicia el portátil, como mucho una vez cada 6 horas
#     (RED_REINICIAR=no para no reiniciar nunca).
# Todo lo que hace queda en el registro: journalctl -u red-vigilante
set -euo pipefail

ESTADO=${RED_ESTADO:-/var/lib/red-vigilante}
INTERNET=${RED_INTERNET:-1.1.1.1 9.9.9.9}
FALLOS=${RED_FALLOS:-3}
FALLOS_DURO=${RED_FALLOS_DURO:-10}
FALLOS_REINICIO=${RED_FALLOS_REINICIO:-30}
REINICIAR=${RED_REINICIAR:-si}
ENTRE_REINICIOS=${RED_ENTRE_REINICIOS:-21600}

log() { echo "[red] $*"; }
contador() { cat "$ESTADO/$1" 2>/dev/null || echo 0; }

# La tarjeta de la salida a internet: la de la ruta por defecto o, si se ha perdido, la primera de verdad que haya
# (cable o Wi-Fi; fuera Docker, Tailscale y puentes).
tarjeta() {
  local DEV
  DEV=$(ip route show default 2>/dev/null | awk '{for (i = 1; i < NF; i++) if ($i == "dev") {print $(i + 1); exit}}')
  if [ -z "$DEV" ]; then
    local RUTA NOMBRE
    for RUTA in /sys/class/net/*; do
      NOMBRE=${RUTA##*/}
      case "$NOMBRE" in lo | docker* | br-* | veth* | tailscale* | virbr* | tun* | wg*) continue ;; esac
      DEV=$NOMBRE
      break
    done
  fi
  echo "$DEV"
}

router() { ip route show default 2>/dev/null | awk '/^default/ {print $3; exit}'; }

llega() {
  local IP
  for IP in "$@"; do
    if ping -c 1 -W 3 "$IP" > /dev/null 2>&1; then return 0; fi
  done
  return 1
}

# Reconecta la tarjeta con lo que la lleve en este portátil (ifupdown, systemd-networkd o NetworkManager), y el Wi-Fi.
reconectar() {
  local DEV=$1
  log "reconecto $DEV"
  if systemctl is-active --quiet NetworkManager 2>/dev/null; then
    nmcli networking off || true
    sleep 2
    nmcli networking on || true
    return 0
  fi
  if systemctl is-active --quiet "wpa_supplicant@$DEV" 2>/dev/null; then
    systemctl restart "wpa_supplicant@$DEV" || true
  fi
  if systemctl is-active --quiet systemd-networkd 2>/dev/null; then
    networkctl reconfigure "$DEV" || systemctl restart systemd-networkd || true
    return 0
  fi
  if command -v ifup > /dev/null 2>&1; then
    ifdown --force "$DEV" > /dev/null 2>&1 || true
    sleep 2
    ifup "$DEV" || systemctl restart networking || true
    return 0
  fi
  systemctl restart networking || true
}

# Más fuerte: la tarjeta apagada y encendida, y después reconectada.
reconectar_duro() {
  local DEV=$1
  log "apago y enciendo $DEV"
  ip link set "$DEV" down || true
  sleep 3
  ip link set "$DEV" up || true
  sleep 3
  reconectar "$DEV"
}

reiniciar_portatil() {
  local ULTIMO AHORA
  if [ "$REINICIAR" != si ]; then
    log "sigue sin red, pero RED_REINICIAR=$REINICIAR: no se reinicia el portátil"
    return 0
  fi
  AHORA=$(date +%s)
  ULTIMO=$(contador reinicio)
  if [ $((AHORA - ULTIMO)) -lt "$ENTRE_REINICIOS" ]; then
    log "sigue sin red; ya se reinició hace menos de $((ENTRE_REINICIOS / 3600)) horas: no se vuelve a reiniciar"
    return 0
  fi
  echo "$AHORA" > "$ESTADO/reinicio"
  rm -f "$ESTADO/fallos"
  log "media hora sin red: reinicio el portátil"
  systemctl reboot
}

pasada() {
  local DEV GW N
  DEV=$(tarjeta)
  GW=$(router)
  # shellcheck disable=SC2086
  if llega $INTERNET; then
    if [ "$(contador fallos)" != 0 ]; then
      log "la red ha vuelto ($DEV)"
    fi
    echo 0 > "$ESTADO/fallos"
    return 0
  fi
  if [ -n "$GW" ] && llega "$GW"; then
    log "llego al router ($GW) pero no a internet: es la conexión de la operadora; aquí no se toca nada"
    echo 0 > "$ESTADO/fallos"
    return 0
  fi
  N=$(( $(contador fallos) + 1 ))
  echo "$N" > "$ESTADO/fallos"
  log "sin red: no llego ni al router (${GW:-sin ruta por defecto}, tarjeta ${DEV:-ninguna}); $N seguidas"
  if [ -z "$DEV" ]; then
    return 0
  fi
  if [ "$N" -ge "$FALLOS_REINICIO" ]; then
    reiniciar_portatil
  elif [ "$N" -ge "$FALLOS_DURO" ] && [ $(( (N - FALLOS_DURO) % 5 )) -eq 0 ]; then
    reconectar_duro "$DEV"
  elif [ "$N" -ge "$FALLOS" ] && [ $(( (N - FALLOS) % 3 )) -eq 0 ]; then
    reconectar "$DEV"
  fi
}

estado() {
  local DEV GW
  DEV=$(tarjeta)
  GW=$(router)
  log "tarjeta: ${DEV:-ninguna}; router: ${GW:-sin ruta por defecto}"
  ip -br addr show "${DEV:-lo}" 2>/dev/null | sed 's/^/[red] /' || true
  # shellcheck disable=SC2086
  if llega $INTERNET; then log "internet: sí"; else log "internet: no"; fi
  if [ -n "$GW" ] && llega "$GW"; then log "router: responde"; else log "router: no responde"; fi
  log "fallos seguidos: $(contador fallos)"
}

mkdir -p "$ESTADO"
case "${1:-pasada}" in
  pasada) pasada ;;
  estado) estado ;;
  *) echo "uso: $0 [pasada|estado]" >&2; exit 1 ;;
esac
