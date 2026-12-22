#!/usr/bin/env bash
# Copia de lo que no se puede rehacer de BidePlus en casa: .env (las claves, también las de los trabajos), la
# configuración de rclone (los accesos a R2 y a Drive) y, en la fase 2, los datos de Redis. La app no hace falta: cada
# versión está en R2 y en GitHub. Cifrada con age para la misma clave pública que Plusa y subida con rclone al mismo
# sitio; guarda 30 días. Aparte, el historial de los trabajos (capturas y acumulados, datos públicos de transporte)
# se sube sin cifrar y sin borrar nunca nada, solo lo nuevo (BACKUP_HISTORIAL=no para no subirlo). La lanza
# bideplus-backup.timer cada noche; si falla, llega un correo (OnFailure en bideplus-backup.service) y, con
# BACKUP_PING_URL (healthchecks.io), se sabe también si deja de correr.
#
# Para restaurar Redis desde la copia: bin/restaurar-redis.sh (dump.rdb a secas no vale con el AOF puesto).
set -euo pipefail

INFRA="$(cd "$(dirname "$0")/.." && pwd)"
REDIS_DATOS=/srv/data/bideplus-redis
DIAS=30

env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }
compose() { docker compose --project-directory "$INFRA" -f "$INFRA/docker-compose.yml" "$@"; }
redis() { compose exec -T redis redis-cli "$@" | tr -d '\r'; }

avisar() {
  local URL
  URL=$(env_valor BACKUP_PING_URL)
  [ -n "$URL" ] || return 0
  if [ "$1" = fail ]; then URL="$URL/fail"; fi
  curl -fsS -m 10 --retry 2 -o /dev/null --data-raw "$2" "$URL" || true
}
trap 'avisar fail "la copia ha fallado en la línea $LINENO (journalctl -u bideplus-backup)"' ERR

DESTINATARIO=$(env_valor BACKUP_AGE_RECIPIENT)
REMOTO=$(env_valor BACKUP_REMOTO)
if [ -z "$DESTINATARIO" ] || [ -z "$REMOTO" ]; then
  echo "[backup] faltan BACKUP_AGE_RECIPIENT o BACKUP_REMOTO en .env" >&2
  avisar fail 'faltan BACKUP_AGE_RECIPIENT o BACKUP_REMOTO en .env'
  exit 1
fi

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
mkdir -p "$TMP/bideplus"
cp -p "$INFRA/.env" "$TMP/bideplus/env"
RCLONE_CONF=$(rclone config file | tail -n 1)
if [ -f "$RCLONE_CONF" ]; then
  cp -p "$RCLONE_CONF" "$TMP/bideplus/rclone.conf"
fi

# Redis: una foto coherente (BGSAVE), esperando a que acabe de verdad; sin Redis (fase 1), nada.
if compose ps --status running redis 2>/dev/null | grep -q redis; then
  ANTES=$(redis LASTSAVE)
  redis BGSAVE >/dev/null
  for _ in $(seq 1 60); do
    [ "$(redis LASTSAVE)" != "$ANTES" ] && break
    sleep 2
  done
  if [ "$(redis LASTSAVE)" = "$ANTES" ] || ! redis INFO persistence | grep -qx 'rdb_last_bgsave_status:ok'; then
    echo "[backup] Redis no ha terminado bien su foto (BGSAVE)" >&2
    false
  fi
  cp -p "$REDIS_DATOS/dump.rdb" "$TMP/bideplus/redis-dump.rdb"
  echo "[backup] Redis: $(redis DBSIZE) claves"
fi

NOMBRE="bideplus-$(date +%Y%m%d-%H%M).tar.gz.age"
tar -czf - -C "$TMP" bideplus | age -r "$DESTINATARIO" -o "$TMP/$NOMBRE"
rclone copyto --retries 3 "$TMP/$NOMBRE" "$REMOTO/$NOMBRE"
rclone delete --min-age "${DIAS}d" --include 'bideplus-*.tar.gz.age' "$REMOTO"
echo "[backup] subida $NOMBRE a $REMOTO: $(find "$TMP/bideplus" -mindepth 1 -printf '%f ')"

# El historial de los trabajos, si lo hay: solo lo nuevo o cambiado (cada hora es un fichero nuevo), sin borrar nada
# en el remoto. Lo de trabajo/ y estado/ se rehace solo. Los acumulados sin comprimir (.jsonl) cambian cada hora y
# pasan de 1 GB: enteros no caben en la noche, así que van con xz, como los meses acabados, y ocupan la décima parte.
HISTORIAL=$(env_valor TRABAJOS_HISTORIAL)
HISTORIAL=${HISTORIAL:-/srv/data/bideplus-historial}
if [ "$(env_valor BACKUP_HISTORIAL)" != no ] && [ -d "$HISTORIAL" ] && [ -n "$(ls -A "$HISTORIAL")" ]; then
  mkdir -p "$TMP/historial"
  find "$HISTORIAL" -path "$HISTORIAL/acumulados/*.jsonl" -size +0 -printf '%P\n' | while IFS= read -r FICHERO; do
    # Un mes ya comprimido al que le ha llegado algo tarde: el recalibrado se lo añade a su .xz, que sube tal cual.
    if [ -e "$HISTORIAL/$FICHERO.xz" ]; then continue; fi
    mkdir -p "$TMP/historial/$(dirname "$FICHERO")"
    xz -T0 -2 -c "$HISTORIAL/$FICHERO" >"$TMP/historial/$FICHERO.xz"
    touch -r "$HISTORIAL/$FICHERO" "$TMP/historial/$FICHERO.xz"
  done
  rclone copy --retries 3 "$TMP/historial" "$REMOTO/historial"
  rclone copy --retries 3 --exclude 'trabajo/**' --exclude 'estado/**' --exclude 'acumulados/**.jsonl' \
    "$HISTORIAL" "$REMOTO/historial"
  echo "[backup] historial al día en $REMOTO/historial ($(du -sh "$HISTORIAL" | cut -f1) en casa)"
fi
avisar ok "$NOMBRE"
