#!/usr/bin/env bash
# Pruebas de humo de BidePlus: páginas, API, ficheros, cabeceras, redirecciones y que no se sirve nada privado.
#
#   smoke.sh [dirección] [commit]          por defecto http://127.0.0.1:8090 (el nginx de casa, sin pasar por Cloudflare)
#   smoke.sh paridad <casa> <vercel>       el mismo código de respuesta en casa y en Vercel para cada ruta
#
# Con commit, comprueba también que la página lleva esa versión. Sale con 1 si algo falla.
set -uo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
FALLOS=0
# Con el agente de curl, el cortafuegos de Vercel a veces contesta con su prueba anti-bots (403) en vez de la página.
NAVEGADOR='Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'

codigo() { curl -s -o /dev/null -m 30 -A "$NAVEGADOR" -w '%{http_code}' "$1"; }
cabeceras() { curl -s -o /dev/null -D - -m 30 -A "$NAVEGADOR" "$1" | tr -d '\r'; }

esperar() {
  local NOMBRE=$1 OBTENIDO=$2 ESPERADO=$3
  if [ "$OBTENIDO" = "$ESPERADO" ]; then
    echo "  bien  $NOMBRE"
  else
    echo "  MAL   $NOMBRE: $OBTENIDO (se esperaba $ESPERADO)"
    FALLOS=1
  fi
}

# Rutas de cada tipo: páginas (shell.php), API (index.php), ficheros, reescrituras y bloqueos de vercel.json.
RUTAS=(
  / /mapa /estado /planificador /?red=metro /no-existe-esta-pagina
  /api/lines /api/status /api/alerts /api/app/version /api/push/key /api/no-existe
  /css/style-bide.css /js/networks.js /manifest-bide.json /sw.js /robots.txt /sitemap.xml /404.html
  /lib/leaflet/leaflet.js /planificador/pantallas/ /favicon.ico
  /data/bizkaibus.sqlite /api/Core/Store.php /engine/ /scripts/build-database.php /dev-router.php /vercel.json
  /README.md /.gitignore /.env /api/index.php /api/shell.php
)

if [ "${1:-}" = paridad ]; then
  CASA=${2:?uso: smoke.sh paridad <casa> <vercel>}
  VERCEL=${3:?uso: smoke.sh paridad <casa> <vercel>}
  echo "Paridad: $CASA frente a $VERCEL"
  for RUTA in "${RUTAS[@]}"; do
    DE_VERCEL=$(codigo "$VERCEL$RUTA")
    if [ "$DE_VERCEL" = 403 ] && [ "$(codigo "$CASA$RUTA")" != 403 ]; then
      echo "  MAL   $RUTA: Vercel responde 403 (su cortafuegos anti-bots, no casa): repite la paridad en unos minutos"
      FALLOS=1
      sleep 1
      continue
    fi
    esperar "$RUTA" "$(codigo "$CASA$RUTA")" "$DE_VERCEL"
    # Despacio con Vercel: su cortafuegos corta las ráfagas.
    sleep 1
  done
  exit "$FALLOS"
fi

SITIO=${1:-http://127.0.0.1:8090}
COMMIT=${2:-}
echo "Pruebas de humo en $SITIO"

esperar 'nginx vivo' "$(codigo "$SITIO/nginx-salud")" 200
for RUTA in / /mapa /estado '/?red=metro' /api/lines /api/status /api/app/version \
            /css/style-bide.css /js/networks.js /manifest-bide.json /sw.js /sitemap.xml /lib/leaflet/leaflet.js \
            /_vercel/insights/script.js; do
  esperar "$RUTA" "$(codigo "$SITIO$RUTA")" 200
done
esperar '/planificador lleva al inicio (308, de la app)' "$(codigo "$SITIO/planificador")" 308
esperar '/no-existe-esta-pagina (404 de la app)' "$(codigo "$SITIO/no-existe-esta-pagina")" 404
esperar '/api/no-existe' "$(codigo "$SITIO/api/no-existe")" 404

CABECERAS=$(cabeceras "$SITIO/")
for CABECERA in Content-Security-Policy Strict-Transport-Security X-Frame-Options X-Content-Type-Options; do
  esperar "cabecera $CABECERA" "$(grep -ci "^$CABECERA:" <<<"$CABECERAS")" 1
done
# La caché de la app, como en Vercel: el navegador, «public, max-age=0»; la CDN, s-maxage (en casa va en
# Cloudflare-CDN-Cache-Control, que Cloudflare no pasa al navegador).
esperar 'caché de la portada para el navegador (como Vercel)' "$(grep -i '^cache-control:' <<<"$CABECERAS" | cut -d' ' -f2-)" 'public, max-age=0'
if grep -qi '^cf-ray:' <<<"$CABECERAS"; then
  # Por Cloudflare: la segunda petición a la API ya sale de su caché si está la regla de caché (DOMINGO.md, bloque 6).
  cabeceras "$SITIO/api/lines" >/dev/null
  if cabeceras "$SITIO/api/lines" | grep -qiE '^cf-cache-status: (HIT|STALE|REVALIDATED|UPDATING)'; then
    echo "  bien  Cloudflare guarda la API (como la CDN de Vercel)"
  else
    echo "  aviso Cloudflare no guarda la API: falta la regla de caché (DOMINGO.md, bloque 6)"
  fi
else
  esperar 'caché de la portada para la CDN (s-maxage)' "$(grep -ci '^cloudflare-cdn-cache-control:.*s-maxage' <<<"$CABECERAS")" 1
fi
esperar 'caché de los estilos (un día en la CDN)' \
  "$(cabeceras "$SITIO/css/style-bide.css" | grep -ci '^cache-control: public, max-age=0, s-maxage=86400$')" 1
esperar 'caché de un fichero sin regla (la de Vercel)' \
  "$(cabeceras "$SITIO/robots.txt" | grep -ci '^cache-control: public, max-age=0, must-revalidate$')" 1
REDIRECCION=$(cabeceras "$SITIO/planificador/pantallas/")
esperar '/planificador/pantallas/ lleva a / (308)' "$(grep -c '^HTTP/[0-9.]* 308' <<<"$REDIRECCION")$(grep -ci '^location: /\s*$' <<<"$REDIRECCION")" 11

if [ -n "$COMMIT" ]; then
  esperar "la página es la versión ${COMMIT:0:7}" "$(curl -s -m 30 "$SITIO/" | grep -c " · ${COMMIT:0:7}")" 1
fi

# Lo privado no se sirve nunca (la misma lista que mira el despliegue a Vercel).
if [ -f "$DIR/../../../../.github/scripts/comprobar-privado.sh" ]; then
  if EXPUESTAS=$(ESPERA_SEGUNDOS=0 bash "$DIR/../../../../.github/scripts/comprobar-privado.sh" "$SITIO" 2>/dev/null); then
    echo "  bien  nada privado a la vista"
  else
    echo "  MAL   se sirven rutas privadas: $EXPUESTAS"
    FALLOS=1
  fi
fi
for RUTA in /api/index.php /api/shell.php /.env /api/Core/Store.php; do
  esperar "$RUTA no se sirve" "$(codigo "$SITIO$RUTA" | cut -c1)" 4
done

if [ "$FALLOS" = 0 ]; then
  echo "RESULTADO: bien"
else
  echo "RESULTADO: FALLA"
fi
exit "$FALLOS"
