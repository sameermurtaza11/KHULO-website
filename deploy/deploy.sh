#!/usr/bin/env bash
# Zero-surprise deploy for a VPS. Run as the app user from the project root:  bash deploy/deploy.sh
set -euo pipefail
cd "$(dirname "$0")/.."

php artisan down --retry=30 || true
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan storage:link || true
php artisan filament:upgrade
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan queue:restart
php artisan up
echo "Deployed $(git rev-parse --short HEAD)"
