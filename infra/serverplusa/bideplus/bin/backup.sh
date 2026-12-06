#!/usr/bin/env bash
# Copia de lo que no se puede rehacer de BidePlus en casa: .env (las claves) y, en la fase 2, los datos de Redis. La
# app no hace falta: cada versión está en R2 y en GitHub. Cifrada con age para la misma clave pública que Plusa y
# subida con rclone al mismo sitio. La lanza bideplus-backup.timer cada noche; guarda 30 días.
set -euo pipefail

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
REDIS_DATOS=/srv/data/bideplus-redis
DIAS=30

env_valor() { sed -n "s/^$1=//p" "$INFRA/.env" | tail -n 1 | tr -d '"'"'"; }

DESTINATARIO=$(env_valor BACKUP_AGE_RECIPIENT)
REMOTO=$(env_valor BACKUP_REMOTO)
if [ -z "$DESTINATARIO" ] || [ -z "$REMOTO" ]; then
  echo "[backup] faltan BACKUP_AGE_RECIPIENT o BACKUP_REMOTO en .env" >&2
  exit 1
fi

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
mkdir -p "$TMP/bideplus"
cp -p "$INFRA/.env" "$TMP/bideplus/env"
# Redis: una foto coherente (BGSAVE) y el fichero que deja; sin Redis (fase 1), nada.
if docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" ps --status running redis 2>/dev/null | grep -q redis; then
  docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" exec -T redis redis-cli BGSAVE >/dev/null
  sleep 5
  cp -p "$REDIS_DATOS/dump.rdb" "$TMP/bideplus/redis-dump.rdb"
fi

NOMBRE="bideplus-$(date +%Y%m%d-%H%M).tar.gz.age"
tar -czf - -C "$TMP" bideplus | age -r "$DESTINATARIO" -o "$TMP/$NOMBRE"
rclone copyto --retries 3 "$TMP/$NOMBRE" "$REMOTO/$NOMBRE"
rclone delete --min-age "${DIAS}d" --include 'bideplus-*.tar.gz.age' "$REMOTO"
echo "[backup] subida $NOMBRE a $REMOTO"
