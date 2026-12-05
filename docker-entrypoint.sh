#!/usr/bin/env bash
set -e

export PORT=${PORT:-8080}

mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force || true
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

rm -f /etc/nginx/sites-enabled/default
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

php artisan queue:work --tries=3 --sleep=3 &
php artisan reverb:start --host=0.0.0.0 --port=8081 &

php-fpm -D
exec nginx -g "daemon off;"