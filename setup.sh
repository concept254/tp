#!/usr/bin/env bash
# Run once from the Laravel project root, after unzipping this package over a fresh Laravel 13 install.
# Windows: run it in Git Bash, or copy the commands one by one into your terminal.
set -e

composer require inertiajs/inertia-laravel
npm install vue @inertiajs/vue3 lucide-vue-next chart.js axios
npm install -D @vitejs/plugin-vue

# Add the portal settings to .env (only once)
grep -q PORTAL_ADMIN_EMAIL .env || cat .env.portal.example >> .env
echo ">> Edit .env now: set PORTAL_ADMIN_EMAIL / PORTAL_ADMIN_PASSWORD, then press Enter."
read -r _

php artisan migrate --seed
npm run build

# Commit the built assets so the shared host doesn't need Node.
grep -v '^/public/build$' .gitignore > .gitignore.tmp && mv .gitignore.tmp .gitignore

echo ">> Done. Run: php artisan serve   then open http://localhost:8000"
