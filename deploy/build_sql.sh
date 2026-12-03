#!/usr/bin/env bash
# Combine sql/01-04 into build/all.sql with real passwords substituted.
# Usage: APP_USER_PASSWORD=... APP_ADMIN_PASSWORD=... DEV_PASSWORD=... GRADER_PASSWORD=... deploy/build_sql.sh
set -euo pipefail
cd "$(dirname "$0")/.."
: "${APP_USER_PASSWORD:?set APP_USER_PASSWORD}"
: "${APP_ADMIN_PASSWORD:?set APP_ADMIN_PASSWORD}"
: "${DEV_PASSWORD:?set DEV_PASSWORD}"
: "${GRADER_PASSWORD:?set GRADER_PASSWORD}"
mkdir -p build
{
  echo "CREATE DATABASE IF NOT EXISTS sidequest DEFAULT CHARACTER SET utf8mb4;"
  echo "USE sidequest;"
  cat sql/01_schema.sql; echo
  cat sql/02_seed_data.sql; echo
  cat sql/03_final_additions.sql; echo
  sed -e "s|__APP_USER_PASSWORD__|${APP_USER_PASSWORD}|g" \
      -e "s|__APP_ADMIN_PASSWORD__|${APP_ADMIN_PASSWORD}|g" \
      -e "s|__DEV_PASSWORD__|${DEV_PASSWORD}|g" \
      -e "s|__GRADER_PASSWORD__|${GRADER_PASSWORD}|g" sql/04_security.sql
} > build/all.sql
chmod 600 build/all.sql
echo "wrote build/all.sql"
