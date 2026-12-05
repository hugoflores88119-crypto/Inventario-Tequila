#!/bin/sh
set -e

PORT="${PORT:-8080}"

sed -ri "s/Listen 8080/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:8080>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:cache
php artisan route:cache
php artisan migrate --force

exec apache2-foreground
