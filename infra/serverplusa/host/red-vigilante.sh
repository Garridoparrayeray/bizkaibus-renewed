#!/usr/bin/env bash
# El vigilante de la red del portátil. Si deja de llegar al router (el router se ha reiniciado de madrugada y el Wi-Fi
# no se ha vuelto a conectar solo, o la tarjeta se ha quedado colgada), reconecta la red él solo. Lo lanza
# red-vigilante.timer cada minuto.
#
#   red-vigilante.sh            una pasada
#   red-vigilante.sh estado     qué ve ahora, sin tocar nada
#
# Qué hace en cada pasada:
#   - Llega a internet, también por nombre (una web): nada, y apunta por qué tarjeta ha sido.
#   - Llega al router pero no a internet: suele ser la operadora, pero tras actualizarse el router a veces es la conexión
#     de aquí la que se queda sin salida. A los RED_SIN_INTERNET minutos (10) reconecta la tarjeta, y luego cada 30.
#   - No llega ni al router (o no tiene dirección): cuenta un fallo. A los RED_FALLOS seguidos (3: unos 3 minutos)
#     reconecta la tarjeta; si a los RED_FALLOS_DURO (10) sigue igual, la apaga y la enciende; y si a los
#     RED_FALLOS_REINICIO (30: media hora) sigue sin red, reinicia el portátil, como mucho una vez cada 6 horas
#     (RED_REINICIAR=no para no reiniciar nunca). Mientras no toque reiniciar, sigue apagando y encendiendo la tarjeta
#     cada 5 minutos: el router puede volver en cualquier momento.
# Todo lo que hace queda en el registro: journalctl -u red-vigilante
set -euo pipefail

ESTADO=${RED_ESTADO:-/var/lib/red-vigilante}
INTERNET=${RED_INTERNET:-1.1.1.1 9.9.9.9}
# Webs que no van por Cloudflare (los bloqueos del fútbol la cortan): con que conteste una, hay internet de verdad.
WEBS=${RED_WEBS:-https://www.google.com/generate_204 https://www.debian.org/}
SIN_INTERNET=${RED_SIN_INTERNET:-10}
SIN_INTERNET_CADA=${RED_SIN_INTERNET_CADA:-30}
RED_SYS=${RED_SYS:-/sys/class/net}
FALLOS=${RED_FALLOS:-3}
FALLOS_DURO=${RED_FALLOS_DURO:-10}
FALLOS_REINICIO=${RED_FALLOS_REINICIO:-30}
REINICIAR=${RED_REINICIAR:-si}
ENTRE_REINICIOS=${RED_ENTRE_REINICIOS:-21600}

log() { echo "[red] $*"; }
contador() { cat "$ESTADO/$1" 2>/dev/null || echo 0; }

# La tarjeta de la salida a internet: la de la ruta por defecto o, si se ha perdido, la última con la que hubo internet;
# si no se sabe, el Wi-Fi (el portátil va por Wi-Fi y por orden saldría antes el cable, enp1s0, que está suelto) y, sin
# Wi-Fi, la primera de verdad que haya (fuera Docker, Tailscale y puentes).
tarjeta() {
  local DEV
  DEV=$(ip route show default 2>/dev/null | awk '{for (i = 1; i < NF; i++) if ($i == "dev") {print $(i + 1); exit}}')
  if [ -z "$DEV" ]; then
    local RUTA NOMBRE
    NOMBRE=$(cat "$ESTADO/tarjeta" 2>/dev/null || true)
    if [ -n "$NOMBRE" ] && [ -e "$RED_SYS/$NOMBRE" ]; then
      echo "$NOMBRE"
      return 0
    fi
    for RUTA in "$RED_SYS"/*; do
      NOMBRE=${RUTA##*/}
      case "$NOMBRE" in lo | docker* | br-* | veth* | tailscale* | virbr* | tun* | wg*) continue ;; esac
      if [ -e "$RUTA/wireless" ]; then
        DEV=$NOMBRE
        break
      fi
      DEV=${DEV:-$NOMBRE}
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

# Hay internet si contesta una IP y también una web por su nombre: con la IP sola, el DNS puede estar roto.
hay_internet() {
  local WEB
  # shellcheck disable=SC2086
  llega $INTERNET || return 1
  command -v curl > /dev/null 2>&1 || return 0
  for WEB in $WEBS; do
    if curl -fsS -m 8 -o /dev/null "$WEB" > /dev/null 2>&1; then return 0; fi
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

# Sale con 1 si no toca reiniciar.
reiniciar_portatil() {
  local ULTIMO AHORA
  if [ "$REINICIAR" != si ]; then
    log "sigue sin red, pero RED_REINICIAR=$REINICIAR: no se reinicia el portátil"
    return 1
  fi
  AHORA=$(date +%s)
  ULTIMO=$(contador reinicio)
  if [ $((AHORA - ULTIMO)) -lt "$ENTRE_REINICIOS" ]; then
    log "sigue sin red; ya se reinició hace menos de $((ENTRE_REINICIOS / 3600)) horas: no se vuelve a reiniciar"
    return 1
  fi
  echo "$AHORA" > "$ESTADO/reinicio"
  rm -f "$ESTADO/fallos"
  log "media hora sin red: reinicio el portátil"
  systemctl reboot
}

pasada() {
  local DEV GW N M
  DEV=$(tarjeta)
  GW=$(router)
  if hay_internet; then
    if [ "$(contador fallos)" != 0 ] || [ "$(contador sin-internet)" != 0 ]; then
      log "la red ha vuelto ($DEV)"
    fi
    echo 0 > "$ESTADO/fallos"
    echo 0 > "$ESTADO/sin-internet"
    if [ -n "$DEV" ]; then echo "$DEV" > "$ESTADO/tarjeta"; fi
    return 0
  fi
  # Los minutos sin internet cuentan aunque el router conteste a ratos (un Wi-Fi que va y viene).
  M=$(( $(contador sin-internet) + 1 ))
  echo "$M" > "$ESTADO/sin-internet"
  if [ -n "$GW" ] && llega "$GW"; then
    log "llego al router ($GW) pero no a internet; $M minutos"
    echo 0 > "$ESTADO/fallos"
    if [ -n "$DEV" ] && [ "$M" -ge "$SIN_INTERNET" ] && [ $(( (M - SIN_INTERNET) % SIN_INTERNET_CADA )) -eq 0 ]; then
      reconectar "$DEV"
    fi
    return 0
  fi
  N=$(( $(contador fallos) + 1 ))
  echo "$N" > "$ESTADO/fallos"
  log "sin red: no llego ni al router (${GW:-sin ruta por defecto}, tarjeta ${DEV:-ninguna}); $N seguidas"
  if [ -z "$DEV" ]; then
    return 0
  fi
  if [ "$N" -ge "$FALLOS_REINICIO" ] && reiniciar_portatil; then
    return 0
  fi
  if [ "$N" -ge "$FALLOS_DURO" ] && [ $(( (N - FALLOS_DURO) % 5 )) -eq 0 ]; then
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
  if hay_internet; then log "internet: sí"; else log "internet: no"; fi
  if [ -n "$GW" ] && llega "$GW"; then log "router: responde"; else log "router: no responde"; fi
  log "fallos seguidos: $(contador fallos); minutos sin internet: $(contador sin-internet)"
}

mkdir -p "$ESTADO"
case "${1:-pasada}" in
  pasada) pasada ;;
  estado) estado ;;
  *) echo "uso: $0 [pasada|estado]" >&2; exit 1 ;;
esac
