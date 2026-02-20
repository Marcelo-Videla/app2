#!/bin/sh
set -eu

PORT="${PORT:-10000}"
PERSIST_DIR="${PERSIST_DIR:-/var/data}"

mkdir -p "${PERSIST_DIR}/data" "${PERSIST_DIR}/uploads"

ln -sfn "${PERSIST_DIR}/data" /app/data
ln -sfn "${PERSIST_DIR}/uploads" /app/uploads

exec php -S 0.0.0.0:"${PORT}" -t /app
