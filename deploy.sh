#!/usr/bin/env bash
# Update kantor di VPS setelah git push dari laptop.
# Pakai: cd /www/wwwroot/romeverse.space && bash deploy.sh
set -euo pipefail

cd "$(dirname "$0")"

echo "→ Mode perawatan"
php artisan down --retry=15 || true

echo "→ Ambil kode terbaru"
git pull --ff-only

echo "→ Paket PHP"
composer install --no-dev --optimize-autoloader --no-interaction

echo "→ Database"
php artisan migrate --force
php artisan db:seed --class=OfficeSeeder --force

echo "→ Build tampilan"
npm ci --no-audit --no-fund
npm run build

echo "→ Cache produksi"
php artisan optimize:clear
php artisan optimize

echo "→ Hak akses folder"
chown -R www:www storage bootstrap/cache database public/build

php artisan up
echo "✓ Selesai"
