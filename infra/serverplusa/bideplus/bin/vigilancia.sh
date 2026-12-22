#!/usr/bin/env bash
# La vigilancia del directo (.github/workflows/live-health.yml) a su hora: GitHub se salta muchos de sus `schedule`
# (el 21-12-2026 lanzó 2 de 16), así que casa la pide cada hora con repository_dispatch. La lanza
# bideplus-vigilancia.timer. Con VIGILANCIA_PING_URL (healthchecks.io), un ping por pasada y «fail» si GitHub no la acepta.
set -uo pipefail

INFRA="$(cd "$(dirname "$0")/.." && pwd)"

env_valor() { { sed -n "s/^$1=//p" "$INFRA/.env" 2>/dev/null || true; } | tail -n 1 | tr -d '"'"'"; }

avisar() {
  local URL
  URL=$(env_valor VIGILANCIA_PING_URL)
  [ -n "$URL" ] || return 0
  if [ "$1" = fail ]; then URL="$URL/fail"; fi
  curl -fsS -m 10 --retry 2 -o /dev/null --data-raw "$2" "$URL" || true
}

TOKEN=$(env_valor GITHUB_VIGILANCIA_TOKEN)
REPO=$(env_valor GITHUB_VIGILANCIA_REPO)
REPO=${REPO:-Garridoparrayeray/bizkaibus-renewed}
if [ -z "$TOKEN" ]; then
  echo "[vigilancia] falta GITHUB_VIGILANCIA_TOKEN en .env: no se lanza"
  avisar fail 'falta GITHUB_VIGILANCIA_TOKEN'
  exit 1
fi

RESPUESTA=$(curl -sS -m 20 --retry 2 -w '\n%{http_code}' -X POST \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/vnd.github+json' -H 'X-GitHub-Api-Version: 2022-11-28' \
  -d '{"event_type":"live-health"}' "https://api.github.com/repos/$REPO/dispatches" 2>&1)
CODIGO=$(tail -n 1 <<<"$RESPUESTA")
if [ "$CODIGO" = 204 ]; then
  echo "[vigilancia] lanzada en $REPO"
  avisar ok 'lanzada'
  exit 0
fi
# 401: token caducado o mal copiado; 403/404: sin permiso «Contents: write» sobre el repositorio.
echo "[vigilancia] GitHub no la ha aceptado (HTTP $CODIGO): $(head -n 1 <<<"$RESPUESTA" | cut -c1-200)"
avisar fail "HTTP $CODIGO"
exit 1
