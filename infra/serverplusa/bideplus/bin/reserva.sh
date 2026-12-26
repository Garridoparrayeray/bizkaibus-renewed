#!/usr/bin/env bash
# La reserva de la fase 2: manda a Upstash lo cambiado de las suscripciones del Redis de casa (almacen reserva), para
# que Vercel las tenga si pasa a servir. La lanza bideplus-reserva.timer cada 10 minutos.
#
# Mientras www va a Vercel (lo diga el vigía, cambio.sh o el panel de Cloudflare) no copia nada: allí manda Upstash, y
# al volver a casa se suma con «almacen copiar». Si no se sabe a dónde va www, copia como siempre. Con
# RESERVA_PING_URL (healthchecks.io), un ping en cada pasada, también en pausa, y «fail» si la copia falla.
set -uo pipefail

INFRA="$(cd "$(dirname "$0")/.." && pwd)"

env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }

avisar() {
  local URL
  URL=$(env_valor RESERVA_PING_URL)
  [ -n "$URL" ] || return 0
  if [ "$1" = fail ]; then URL="$URL/fail"; fi
  curl -fsS -m 10 --retry 2 -o /dev/null --data-raw "$2" "$URL" || true
}

# En una variable y no con «| grep -q»: grep cierra al encontrarlo, cambio.sh muere al escribir la línea siguiente y con
# pipefail el «if» daba siempre que no.
LUGAR=$("$INFRA/bin/cambio.sh" estado 2>/dev/null || true)
case "$LUGAR" in
  *' va a VERCEL'*)
    echo "[reserva] www va a Vercel: no se copia nada (allí manda Upstash)"
    avisar ok 'en pausa: www va a Vercel'
    exit 0
    ;;
esac

SALIDA=$(docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" run --rm -T almacen reserva 2>&1)
CODIGO=$?
echo "$SALIDA"
if [ "$CODIGO" = 0 ]; then
  avisar ok "$(tail -n 1 <<<"$SALIDA")"
else
  avisar fail "$(tail -n 1 <<<"$SALIDA")"
fi
exit "$CODIGO"
