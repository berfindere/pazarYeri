#!/bin/sh
set -e
cd /app

if [ -n "$RAILWAY_PUBLIC_DOMAIN" ] && [ -z "$APP_URL" ]; then
    export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi

mkdir -p storage/app/public storage/app/private

# Uygulama anahtarı bir kez üretilir ve kalıcı diskte saklanır.
if [ -z "$APP_KEY" ]; then
    [ -s storage/app/app-key ] || (umask 077 && php artisan key:generate --show > storage/app/app-key)
    APP_KEY="$(cat storage/app/app-key)"
    export APP_KEY
fi

# Veritabanı siteyle aynı anda açılıyor olabilir.
tries=0
until php artisan migrate --force; do
    tries=$((tries + 1))
    [ "$tries" -ge 20 ] && echo "Veritabanına bağlanılamadı. DB_URL değişkenini kontrol edin." && exit 1
    sleep 3
done

php artisan demo:install
php artisan optimize

(while true; do php artisan queue:work --tries=3 --backoff=30 --max-time=3600 --memory=128 || sleep 5; done) &
(while true; do php artisan schedule:work || sleep 5; done) &

exec frankenphp run --config /etc/caddy/Caddyfile
