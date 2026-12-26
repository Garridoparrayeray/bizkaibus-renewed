#!/usr/bin/env bash
# Restaura el Redis de casa (fase 2) desde un dump.rdb: el que guarda cada noche backup.sh o el de otra máquina.
#
#   restaurar-redis.sh <dump.rdb>
#
# Con el AOF puesto (redis/redis.conf), Redis no lee dump.rdb al arrancar: arranca vacío y al rato lo machaca (probado
# con Redis 7). Por eso arranca una vez con «--appendonly no», que sí carga la copia, enciende el AOF en caliente
# (lo reescribe desde la memoria) y vuelve a arrancar normal. Lo de antes queda apartado en <datos>.antes-<fecha>; si
# algo falla por el camino, lo vuelve a poner. Mientras dura (menos de un minuto), la app va sin almacén, y la reserva
# de cada 10 minutos se para: con Redis a medias, borraría en Upstash lo que no ve en casa.
# -E: sin él, el «trap ERR» no salta con lo que falla dentro de las funciones (compose, cli) y no se deshacía nada.
set -Eeuo pipefail

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
DATOS=/srv/data/bideplus-redis
TEMPORAL=bideplus-redis-restaurar
COPIA=${1:?uso: restaurar-redis.sh <dump.rdb>}

log() { echo "[restaurar] $*"; }
compose() { docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" "$@"; }
cli() { docker exec "$TEMPORAL" redis-cli "$@" | tr -d '\r'; }
dato() { sed -n "s/^$1://p" <<<"$2"; }

[ -s "$COPIA" ] || { log "ERROR: $COPIA no existe o está vacío"; exit 1; }
[ "$(head -c 5 "$COPIA")" = REDIS ] || { log "ERROR: $COPIA no es un dump.rdb de Redis"; exit 1; }

APARTADO="$DATOS.antes-$(date +%Y%m%d-%H%M%S)"
RESERVA=bideplus-reserva.timer
RESERVA_EN_MARCHA=no
reanudar_reserva() {
  if [ "$RESERVA_EN_MARCHA" = si ]; then systemctl start "$RESERVA" || log "AVISO: enciende a mano $RESERVA"; fi
}
deshacer() {
  # En un $(…) solo falla lo de dentro: decide quien lo llama.
  if [ "$BASH_SUBSHELL" -gt 0 ]; then exit 1; fi
  trap - ERR
  # A la salida de errores: lo que falla suele ir con «>/dev/null» y el mensaje se perdía con ello.
  log "ERROR: algo ha fallado; vuelvo a poner los datos de antes" >&2
  docker rm -f "$TEMPORAL" >/dev/null 2>&1 || true
  if [ -d "$APARTADO" ]; then
    rm -rf "$DATOS"
    mv "$APARTADO" "$DATOS"
  fi
  compose up -d redis srh >/dev/null 2>&1 || true
  reanudar_reserva
  exit 1
}
trap deshacer ERR

if systemctl is-active --quiet "$RESERVA" 2>/dev/null; then
  RESERVA_EN_MARCHA=si
  systemctl stop "$RESERVA"
fi
log "paro srh y redis"
compose stop srh redis >/dev/null
if [ -d "$DATOS" ]; then
  mv "$DATOS" "$APARTADO"
  log "lo de antes, apartado en $APARTADO"
fi
mkdir -p "$DATOS"
cp "$COPIA" "$DATOS/dump.rdb"

# 1. Cargar la copia: el mismo servicio, sin AOF.
compose run -d --rm --no-deps --name "$TEMPORAL" redis \
  redis-server /usr/local/etc/redis/redis.conf --appendonly no >/dev/null
for _ in $(seq 1 30); do
  [ "$(cli PING 2>/dev/null)" = PONG ] && break
  sleep 1
done
CLAVES=$(cli DBSIZE)
log "cargadas $CLAVES claves de $COPIA"
[ "$CLAVES" -gt 0 ]

# 2. El AOF otra vez, reescrito desde lo cargado; después se apaga guardando.
cli CONFIG SET appendonly yes >/dev/null
for _ in $(seq 1 60); do
  P=$(cli INFO persistence)
  if [ "$(dato aof_enabled "$P")" = 1 ] && [ "$(dato aof_rewrite_in_progress "$P")" = 0 ] \
      && [ "$(dato aof_rewrite_scheduled "$P")" = 0 ]; then
    break
  fi
  sleep 1
done
[ "$(dato aof_last_bgrewrite_status "$P")" = ok ]
cli SHUTDOWN >/dev/null 2>&1 || true
for _ in $(seq 1 30); do
  docker inspect "$TEMPORAL" >/dev/null 2>&1 || break
  sleep 1
done

# 3. Normal, con su AOF nuevo.
compose up -d --wait --wait-timeout 120 redis srh >/dev/null
AHORA=$(compose exec -T redis redis-cli DBSIZE | tr -d '\r')
trap - ERR
reanudar_reserva
log "hecho: Redis arranca con $AHORA claves (la copia traía $CLAVES; alguna puede haber caducado entretanto)"
log "cuando lo des por bueno: rm -rf $APARTADO"
