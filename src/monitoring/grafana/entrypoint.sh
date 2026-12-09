#!/bin/sh
# Prepara el provisioning de Grafana sin escribir en la copia de trabajo (spec 011, FR-023a).
# El repositorio se monta de solo lectura en provisioning-src; aquí se copia a la ruta real y se
# añade alerting-discord/ únicamente si hay webhook. Sin webhook, Grafana arranca igual.
set -e

SRC=/etc/grafana/provisioning-src
DST=/etc/grafana/provisioning

mkdir -p "$DST"
for dir in "$SRC"/*/; do
  name=$(basename "$dir")
  [ "$name" = "alerting-discord" ] && continue
  mkdir -p "$DST/$name"
  cp -R "$dir". "$DST/$name/"
done

if [ -n "$DISCORD_WEBHOOK_URL" ]; then
  mkdir -p "$DST/alerting"
  cp -R "$SRC/alerting-discord/." "$DST/alerting/"
fi

exec /run.sh "$@"
