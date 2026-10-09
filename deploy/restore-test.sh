#!/usr/bin/env bash
# Proves a backup can be restored. Restores the newest backup zip into a scratch dir + scratch DB and checks it.
# Usage: bash deploy/restore-test.sh /path/to/khulo/backup.zip   (DB_* creds with CREATE DATABASE rights in .env)
set -euo pipefail
ZIP="${1:?path to backup zip}"
WORK=$(mktemp -d)
unzip -q "$ZIP" -d "$WORK"
SQL=$(find "$WORK" -name '*.sql*' | head -1)
[ -n "$SQL" ] || { echo "No SQL dump in backup"; exit 1; }
set -a; source .env; set +a
SCRATCH="khulo_restore_test"
mysql -h"$DB_HOST" -u"$DB_USERNAME" -p"$DB_PASSWORD" -e "DROP DATABASE IF EXISTS $SCRATCH; CREATE DATABASE $SCRATCH CHARACTER SET utf8mb4;"
case "$SQL" in *.gz) gunzip -c "$SQL" ;; *) cat "$SQL" ;; esac | mysql -h"$DB_HOST" -u"$DB_USERNAME" -p"$DB_PASSWORD" "$SCRATCH"
ORDERS=$(mysql -N -h"$DB_HOST" -u"$DB_USERNAME" -p"$DB_PASSWORD" "$SCRATCH" -e "SELECT COUNT(*) FROM orders")
echo "Restored OK — orders in backup: $ORDERS; files restored to: $WORK"
mysql -h"$DB_HOST" -u"$DB_USERNAME" -p"$DB_PASSWORD" -e "DROP DATABASE $SCRATCH"
