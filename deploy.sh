#!/usr/bin/env bash
# Run on the server (over SSH) from the project folder after every `git push`:  bash deploy.sh
set -e
cd "$(dirname "$0")"

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
echo ">> Deployed."
