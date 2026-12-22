#!/usr/bin/env bash
# Comprueba la configuración de casa sin enseñar ningún valor secreto: qué variables de .env están puestas y si la app
# usa las mismas claves que Vercel. Uso: check-env.sh [dirección de Vercel]. Por defecto, www pedido directamente a
# Vercel (el destino CNAME de cambio.sh), aunque su DNS vaya a casa. También mira la clave de age de la segunda vía del
# despliegue (si está y con permisos 600; nunca su contenido).
#
# Lo importante es la clave VAPID: si casa usara otra, todas las suscripciones a avisos dejarían de funcionar.
set -uo pipefail

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
VERCEL=${1:-https://www.bideplus.eus}
CASA=http://127.0.0.1:8090
FALLOS=0

puesta() { grep -qE "^$1=.+" "$INFRA/.env" 2>/dev/null; }

linea() {
  local NOMBRE=$1 NECESARIA=$2 PARA=$3
  if puesta "$NOMBRE"; then
    printf '  puesta     %-22s %s\n' "$NOMBRE" "$PARA"
  elif [ "$NECESARIA" = si ]; then
    printf '  FALTA      %-22s %s\n' "$NOMBRE" "$PARA"
    FALLOS=1
  else
    printf '  (sin)      %-22s %s\n' "$NOMBRE" "$PARA"
  fi
}

[ -f "$INFRA/.env" ] || { echo "No hay $INFRA/.env (cópialo de .env.example)"; exit 1; }
if [ "$(stat -c %a "$INFRA/.env")" != 600 ]; then
  echo "AVISO: .env debería tener permisos 600 (chmod 600 $INFRA/.env)"
  FALLOS=1
fi

echo "Variables de $INFRA/.env (solo si están, nunca su valor):"
linea TUNNEL_TOKEN si 'el túnel de Cloudflare de BidePlus'
linea STORE_URL si 'el almacén de la app (fase 1: la URL REST de Upstash; fase 2: http://srh:80)'
linea STORE_TOKEN si 'su token'
linea VAPID_PUBLIC_KEY no 'notificaciones push: la MISMA que en Vercel (vacía si allí no está: va en el almacén)'
linea VAPID_PRIVATE_KEY no 'notificaciones push: la MISMA que en Vercel (vacía si allí no está: va en el almacén)'
linea BIDE_CRON_SECRET si 'el cron de cada minuto (/api/live/record): la MISMA que en Vercel'
linea BIDE_VISITS_KEY no 'leer el recuento de usuarios únicos (/api/visits) desde el panel: la MISMA que en Vercel y en el Worker'
linea R2_REMOTO si 'remoto de rclone y bucket de las versiones (p. ej. r2casa:bideplus-casa)'
linea CASA_AGE_IDENTITY no 'clave de age de la segunda vía (vacía: casa-age.key junto a .env)'
linea CF_ZONE_ID no 'para vaciar la caché de Cloudflare al desplegar'
linea CF_PURGE_TOKEN no 'ídem (permiso «Cache Purge» de la zona bideplus.eus)'
linea CF_CAMBIO_TOKEN no 'el cambio de www (bin/cambio.sh): «DNS › Edit» de la zona y «Cloudflare Tunnel › Edit»'
linea DEPLOY_PING_URL no 'healthchecks.io del despliegue'
linea VIGIA_PING_URL no 'healthchecks.io del vigía (bin/vigia.sh)'
linea VIGIA_FUTBOL no 'el vigía y el fútbol: franja (si está vacía), ip o no'
linea VERCEL_CNAME no 'destino de Vercel para www (vacía: el de siempre, en cambio.sh)'
linea BACKUP_AGE_RECIPIENT no 'copias cifradas (la misma clave pública que Plusa)'
linea BACKUP_REMOTO no 'remoto de rclone para las copias (como Plusa)'
linea BACKUP_PING_URL no 'healthchecks.io de la copia de cada noche (bin/backup.sh)'
linea BACKUP_HISTORIAL no 'no: el historial de los trabajos no se sube con la copia'
linea UPSTASH_URL no 'fase 2: Upstash, solo para la copia de reserva'
linea UPSTASH_TOKEN no 'fase 2: su token'
linea REDIS_REST_TOKEN no 'fase 2: token de SRH (y STORE_TOKEN igual)'
linea RESERVA_PING_URL no 'fase 2: healthchecks.io de la reserva a Upstash (bin/reserva.sh)'
linea GITHUB_VIGILANCIA_TOKEN no 'token de GitHub para pedir la vigilancia del directo cada hora (bin/vigilancia.sh)'
linea VIGILANCIA_PING_URL no 'healthchecks.io de la vigilancia del directo (bin/vigilancia.sh)'

# La segunda vía del despliegue (la copia cifrada de GitHub, si R2 no responde): la clave privada de age del servidor,
# donde la busca deploy.sh. Solo si está y sus permisos.
IDENTIDAD=${CASA_AGE_IDENTITY:-$(sed -n 's/^CASA_AGE_IDENTITY=//p' "$INFRA/.env" | tail -n 1 | tr -d '"'"'")}
IDENTIDAD=${IDENTIDAD:-$INFRA/casa-age.key}
echo
echo "La segunda vía del despliegue (GitHub, si R2 no responde):"
if [ ! -f "$IDENTIDAD" ]; then
  echo "  (sin) no está la clave de age $IDENTIDAD: si R2 no responde, no llegan versiones (CASA.md, sección 4)"
elif [ "$(stat -c %a "$IDENTIDAD")" != 600 ]; then
  echo "  MAL   la clave $IDENTIDAD tiene permisos $(stat -c %a "$IDENTIDAD") y tienen que ser 600 (chmod 600 $IDENTIDAD)"
  FALLOS=1
elif ! command -v age >/dev/null; then
  echo "  MAL   la clave $IDENTIDAD está, pero falta age (apt install -y age)"
  FALLOS=1
else
  echo "  bien  la clave $IDENTIDAD está, con permisos 600"
fi

# www pedido a la máquina de Vercel, salvo que se dé otra dirección.
DIRECTO=()
if [ -z "${1:-}" ]; then
  DESTINO=$(sed -n 's/^VERCEL_CNAME=//p' "$INFRA/.env" | tail -n 1 | tr -d '"'"'")
  DIRECTO=(--connect-to "www.bideplus.eus:443:${DESTINO:-f1b49ffefd2929f8.vercel-dns-017.com}:443")
fi

echo
echo "La app de casa frente a $VERCEL${DIRECTO:+ (directo a Vercel)}:"
CLAVE_CASA=$(curl -s -m 20 "$CASA/api/push/key" | jq -r '.publicKey // .key // empty' 2>/dev/null)
# Con el agente de curl, el cortafuegos de Vercel a veces contesta con su prueba anti-bots (403) en vez de la clave.
NAVEGADOR='Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'
CABECERAS_VERCEL=$(mktemp)
CLAVE_VERCEL=$(curl -sL -m 20 -A "$NAVEGADOR" -D "$CABECERAS_VERCEL" "${DIRECTO[@]}" "$VERCEL/api/push/key" | jq -r '.publicKey // .key // empty' 2>/dev/null)
CODIGO_VERCEL=$(tr -d '\r' < "$CABECERAS_VERCEL" | awk '/^HTTP\// { sCodigo = $2 } END { print sCodigo }')
CORTAFUEGOS=$(tr -d '\r' < "$CABECERAS_VERCEL" | grep -i '^x-vercel-mitigated:' || true)
rm -f "$CABECERAS_VERCEL"
if [ -z "$CLAVE_CASA" ]; then
  echo "  MAL   casa no da clave de notificaciones (/api/push/key): ¿VAPID o almacén?"
  FALLOS=1
elif [ -z "$CLAVE_VERCEL" ] && [ -n "$CORTAFUEGOS" ]; then
  echo "  MAL   Vercel responde $CODIGO_VERCEL con su cortafuegos ($CORTAFUEGOS), no con la clave: corta las ráfagas y"
  echo "        suele soltar en un rato; si sigue, mira Firewall en el panel de Vercel (CASA.md, sección 8)"
  FALLOS=1
elif [ -z "$CLAVE_VERCEL" ]; then
  echo "  MAL   no se ha podido leer la clave de Vercel ($VERCEL/api/push/key): responde ${CODIGO_VERCEL:-nada}"
  FALLOS=1
elif [ "$CLAVE_CASA" != "$CLAVE_VERCEL" ]; then
  echo "  MAL   la clave de notificaciones de casa (${CLAVE_CASA:0:12}…) no es la de Vercel (${CLAVE_VERCEL:0:12}…)"
  FALLOS=1
else
  echo "  bien  la misma clave de notificaciones que Vercel (${CLAVE_CASA:0:12}…)"
fi
ESTADO_CASA=$(curl -s -o /dev/null -m 20 -w '%{http_code}' "$CASA/api/status")
echo "  /api/status en casa: $ESTADO_CASA"

if [ "$FALLOS" = 0 ]; then
  echo "RESULTADO: bien"
else
  echo "RESULTADO: FALLA"
fi
exit "$FALLOS"
