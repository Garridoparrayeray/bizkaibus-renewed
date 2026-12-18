#!/usr/bin/env bash
# El cambio de www.bideplus.eus entre Vercel y casa, de ida y de vuelta, en un minuto y sin dejar a nadie fuera.
#
#   cambio.sh estado    a dónde va www ahora y si el túnel ya tiene su ruta
#   cambio.sh casa      comprueba casa por Cloudflare; pone la ruta de www en el túnel (no cambia nada mientras el DNS
#                       siga en Vercel); edita el registro www para que vaya al túnel, con la nube naranja; vacía la caché
#   cambio.sh vercel    el registro www otra vez a Vercel, en DNS only (la ruta del túnel se queda: no molesta)
#
# El registro se edita en su sitio, nunca se borra: desde el panel hay que borrar el de Vercel antes de que el túnel
# acepte el nombre, y en esos segundos un resolvedor que pregunte guarda «no existe» hasta media hora.
#
# Necesita en .env CF_ZONE_ID y CF_CAMBIO_TOKEN: un token con «Zone › DNS › Edit» de bideplus.eus y «Account ›
# Cloudflare Tunnel › Edit». La cuenta y el túnel salen de TUNNEL_TOKEN. Ningún token sale por pantalla.
set -euo pipefail
# Un error dentro de $(…) para también el script, no solo esa subcapa.
shopt -s inherit_errexit

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
API=${CF_API:-https://api.cloudflare.com/client/v4}
NOMBRE=${CAMBIO_NOMBRE:-www.bideplus.eus}
PRUEBA=${CAMBIO_PRUEBA:-https://casa.bideplus.eus}
VERCEL_POR_DEFECTO=f1b49ffefd2929f8.vercel-dns-017.com

log() { echo "[cambio] $*"; }
falla() { echo "[cambio] ERROR: $*" >&2; exit 1; }
env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }

ZONA=$(env_valor CF_ZONE_ID)
TOKEN=$(env_valor CF_CAMBIO_TOKEN)
VERCEL=$(env_valor VERCEL_CNAME)
VERCEL=${VERCEL:-$VERCEL_POR_DEFECTO}
if [ -z "$ZONA" ] || [ -z "$TOKEN" ]; then
  falla "faltan CF_ZONE_ID o CF_CAMBIO_TOKEN en $INFRA/.env"
fi

# TUNNEL_TOKEN es un JSON en base64: la cuenta («a»), el túnel («t») y su secreto («s»), que aquí no se usa.
del_tunel() {
  local CRUDO
  CRUDO=$(env_valor TUNNEL_TOKEN)
  while [ $((${#CRUDO} % 4)) -ne 0 ]; do CRUDO="$CRUDO="; done
  printf '%s' "$CRUDO" | base64 -d 2>/dev/null | jq -r --arg k "$1" '.[$k] // empty' 2>/dev/null || true
}
CUENTA=$(del_tunel a)
TUNEL=$(del_tunel t)
if [ -z "$CUENTA" ] || [ -z "$TUNEL" ]; then
  falla "TUNNEL_TOKEN no está en .env o no es un token de túnel"
fi
DESTINO_CASA="$TUNEL.cfargotunnel.com"

# Una llamada a la API de Cloudflare; si no sale bien, para con el error que da (nunca con el token).
api() {
  local ARGS=(-sS -m 30 -X "$1" "$API$2" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json')
  local RESPUESTA
  if [ $# -ge 3 ]; then
    ARGS+=(--data "$3")
  fi
  RESPUESTA=$(curl "${ARGS[@]}") || falla "$1 $2: Cloudflare no responde"
  if [ "$(jq -r '.success' <<<"$RESPUESTA" 2>/dev/null)" != true ]; then
    falla "$1 $2: $(jq -c '.errors' <<<"$RESPUESTA" 2>/dev/null || printf '%s' "${RESPUESTA:0:200}")"
  fi
  printf '%s' "$RESPUESTA"
}

registros() { api GET "/zones/$ZONA/dns_records?name=$NOMBRE" | jq -c '.result'; }
configuracion() { api GET "/accounts/$CUENTA/cfd_tunnel/$TUNEL/configurations" | jq -c '.result.config // {}'; }

# El único registro de www (si hubiera más o ninguno, mejor mirarlo a mano antes de tocar nada).
registro_www() {
  local LISTA
  LISTA=$(registros)
  if [ "$(jq length <<<"$LISTA")" != 1 ]; then
    falla "$NOMBRE tiene $(jq length <<<"$LISTA") registros y se esperaba uno: míralo en Cloudflare › DNS"
  fi
  jq -c '.[0]' <<<"$LISTA"
}

apuntar() {
  local ID=$1 DESTINO=$2 NUBE=$3
  api PATCH "/zones/$ZONA/dns_records/$ID" "$(jq -nc --arg n "$NOMBRE" --arg c "$DESTINO" --argjson p "$NUBE" \
    '{type: "CNAME", name: $n, content: $c, proxied: $p, ttl: 1}')" > /dev/null
}

# Como tras cada versión (deploy.sh): fuera la caché de Cloudflare, para que nadie vea una copia vieja.
vaciar_cache() {
  local PURGA
  PURGA=$(env_valor CF_PURGE_TOKEN)
  if [ -z "$PURGA" ]; then
    log "AVISO: sin CF_PURGE_TOKEN; vacía la caché a mano (Caching › Configuration › Purge Everything)"
    return 0
  fi
  if curl -fsS -m 20 -X POST "$API/zones/$ZONA/purge_cache" -H "Authorization: Bearer $PURGA" \
      -H 'Content-Type: application/json' --data '{"purge_everything":true}' -o /dev/null; then
    log "caché de Cloudflare vaciada"
  else
    log "AVISO: no se ha podido vaciar la caché; hazlo a mano (Caching › Configuration › Purge Everything)"
  fi
}

# ¿Ha sido el vigía externo (infra/cloudflare/vigia-externo) el último en tocar el registro? Deja en el comentario
# «vigia-externo <hora>» en el mismo cambio, así que esa hora y la del último cambio del registro coinciden; si después
# lo ha tocado otro (este script o el panel), ya no.
del_vigia_externo() {
  local COMENTARIO MARCA CAMBIADO
  COMENTARIO=$(jq -r '.comment // ""' <<<"$1")
  case "$COMENTARIO" in
    "vigia-externo "*) ;;
    *) return 1 ;;
  esac
  MARCA=$(date -d "${COMENTARIO#vigia-externo }" +%s 2>/dev/null) || return 1
  CAMBIADO=$(date -d "$(jq -r '.modified_on // ""' <<<"$1")" +%s 2>/dev/null) || return 1
  [ $((CAMBIADO - MARCA)) -le 300 ] && [ $((MARCA - CAMBIADO)) -le 300 ]
}
estado() {
  local REG CONTENIDO NUBE CONF
  REG=$(registro_www)
  CONTENIDO=$(jq -r '.content' <<<"$REG")
  NUBE=$(jq -r 'if .proxied then "nube naranja" else "DNS only" end' <<<"$REG")
  case "$CONTENIDO" in
    "$DESTINO_CASA") log "$NOMBRE va a CASA (túnel, $NUBE)" ;;
    "$VERCEL") log "$NOMBRE va a VERCEL ($NUBE)" ;;
    *) log "$NOMBRE va a otro sitio: $(jq -r '.type' <<<"$REG") $CONTENIDO ($NUBE)" ;;
  esac
  if [ "$CONTENIDO" = "$VERCEL" ] && del_vigia_externo "$REG"; then
    log "lo ha pasado a Vercel el vigía externo ($(jq -r '.comment' <<<"$REG"))"
  fi
  CONF=$(configuracion)
  if jq -e --arg n "$NOMBRE" 'any(.ingress[]?; .hostname == $n)' <<<"$CONF" > /dev/null; then
    log "el túnel tiene la ruta de $NOMBRE"
  else
    log "el túnel aún no tiene la ruta de $NOMBRE"
  fi
}

a_casa() {
  local REG CONF SERVICIO SALIDA
  # 1. Casa tiene que responder por Cloudflare (túnel y certificado) y pasar las pruebas de humo, o no se toca nada.
  curl -fsS -m 20 -o /dev/null "$PRUEBA/api/status" \
    || falla "$PRUEBA no responde (¿túnel, certificado de Cloudflare aún sin activar, o una IP de Cloudflare bloqueada por el fútbol? mira hayahora.futbol): no se cambia nada"
  SALIDA=$(mktemp)
  if ! "$INFRA/bin/smoke.sh" "$PRUEBA" > "$SALIDA" 2>&1; then
    grep -E 'MAL' "$SALIDA" >&2 || tail -n 5 "$SALIDA" >&2
    rm -f "$SALIDA"
    falla "las pruebas de humo fallan en $PRUEBA: no se cambia nada"
  fi
  rm -f "$SALIDA"
  log "casa responde bien por Cloudflare ($PRUEBA)"

  # 2. La ruta de www en el túnel, con el mismo servicio que la de pruebas y delante de la última (la que da 404 a lo
  # que no conoce). Mientras el DNS siga en Vercel no le llega nada.
  CONF=$(configuracion)
  if jq -e --arg n "$NOMBRE" 'any(.ingress[]?; .hostname == $n)' <<<"$CONF" > /dev/null; then
    log "el túnel ya tenía la ruta de $NOMBRE"
  else
    SERVICIO=$(jq -r --arg h "${PRUEBA#https://}" '[.ingress[]? | select(.hostname == $h) | .service][0] // "http://web:80"' <<<"$CONF")
    CONF=$(jq -c --arg n "$NOMBRE" --arg s "$SERVICIO" \
      '.ingress = ([{hostname: $n, service: $s}] + ((.ingress // []) | if length == 0 then [{service: "http_status:404"}] else . end))' <<<"$CONF")
    api PUT "/accounts/$CUENTA/cfd_tunnel/$TUNEL/configurations" "$(jq -c '{config: .}' <<<"$CONF")" > /dev/null
    log "ruta de $NOMBRE añadida al túnel ($SERVICIO); unos segundos para que la coja cloudflared"
    sleep "${CAMBIO_ESPERA:-10}"
  fi

  # 3. El registro, editado en su sitio.
  REG=$(registro_www)
  apuntar "$(jq -r '.id' <<<"$REG")" "$DESTINO_CASA" true
  log "$NOMBRE → casa (túnel, nube naranja). Antes iba a $(jq -r '.content' <<<"$REG")"
  vaciar_cache
  log "hecho: en unos 5 minutos llega todo el mundo (lo que tardan en caducar las respuestas de antes)."
  log "Vuelta atrás: $0 vercel"
}

a_vercel() {
  local REG
  REG=$(registro_www)
  apuntar "$(jq -r '.id' <<<"$REG")" "$VERCEL" false
  log "$NOMBRE → Vercel ($VERCEL, DNS only). En unos 5 minutos llega todo el mundo."
  log "Con la fase 2, la reserva se para sola mientras www vaya a Vercel; al volver a casa,"
  log "«docker compose run --rm almacen copiar» antes de «$0 casa»."
}

case "${1:-estado}" in
  estado) estado ;;
  casa) a_casa ;;
  vercel) a_vercel ;;
  *) falla "uso: $0 estado|casa|vercel" ;;
esac
