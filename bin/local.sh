#!/usr/bin/env bash
# Start the API on http://localhost:8000 with its MariaDB on 127.0.0.1:3308
set -euo pipefail

cd "$(dirname "$0")/.."
MARIADB_ROOT_PASSWORD=$(grep -E '^DATABASE_URL=' .env.local | tail -1 | sed -nE 's#.*mysql://root:([^@]*)@.*#\1#p')
export MARIADB_ROOT_PASSWORD
docker compose -f docker-compose.local.yml up -d --build --wait
echo "API: http://localhost:8000"
