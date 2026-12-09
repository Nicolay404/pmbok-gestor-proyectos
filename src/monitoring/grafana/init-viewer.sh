#!/bin/sh
# Crea o actualiza el usuario de solo lectura (rol Viewer) de Grafana. Idempotente (spec 011, research R14).
set -eu

API="http://grafana:3000/api"
AUTH="$GF_ADMIN_USER:$GF_ADMIN_PASSWORD"

i=0
until curl -fsS "$API/health" >/dev/null 2>&1; do
  i=$((i + 1))
  [ "$i" -gt 60 ] && { echo "Grafana no respondió" >&2; exit 1; }
  sleep 2
done

body=$(printf '{"name":"%s","login":"%s","password":"%s"}' "$GF_VIEWER_USER" "$GF_VIEWER_USER" "$GF_VIEWER_PASSWORD")
code=$(curl -sS -o /tmp/crear.json -w '%{http_code}' -u "$AUTH" -H 'Content-Type: application/json' -X POST -d "$body" "$API/admin/users")

if [ "$code" = "200" ]; then
  id=$(sed -n 's/.*"id":\([0-9]*\).*/\1/p' /tmp/crear.json)
elif [ "$code" = "412" ] || [ "$code" = "409" ]; then
  id=$(curl -fsS -u "$AUTH" "$API/users/lookup?loginOrEmail=$GF_VIEWER_USER" | sed -n 's/.*"id":\([0-9]*\).*/\1/p')
  curl -fsS -u "$AUTH" -H 'Content-Type: application/json' -X PUT \
    -d "$(printf '{"password":"%s"}' "$GF_VIEWER_PASSWORD")" "$API/admin/users/$id/password" >/dev/null
else
  echo "No se pudo crear el usuario (HTTP $code)" >&2
  exit 1
fi

curl -fsS -u "$AUTH" -H 'Content-Type: application/json' -X PATCH \
  -d '{"role":"Viewer"}' "$API/org/users/$id" >/dev/null
echo "Usuario de solo lectura listo"
