# Canlı ortam: site, kuyruk işçisi ve zamanlanmış görevler tek kapta çalışır.
# Ürün görselleri kalıcı diskte durur; işçinin de aynı diske erişmesi gerekir.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs

FROM node:22-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm install --no-audit --no-fund
COPY vite.config.js ./
COPY resources resources
COPY app app
# app.css, Flux ve Laravel'in şablonlarını da tarar.
COPY --from=vendor /app/vendor vendor
RUN npm run build

FROM dunglas/frankenphp:1-php8.4-bookworm
RUN install-php-extensions pdo_mysql gd intl zip bcmath exif opcache pcntl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
COPY --from=vendor /app/vendor vendor
COPY --from=assets /app/public/build public/build
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-algotur.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile

ENV APP_NAME=AlGötür APP_ENV=production APP_DEBUG=false \
    APP_LOCALE=tr APP_FALLBACK_LOCALE=en APP_FAKER_LOCALE=tr_TR \
    LOG_CHANNEL=stderr LOG_LEVEL=info \
    DB_CONNECTION=mysql SESSION_DRIVER=database SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database QUEUE_CONNECTION=database SCOUT_DRIVER=database \
    MAIL_MAILER=log MAIL_FROM_ADDRESS=bilgi@algotur.test EMAIL_VERIFICATION=false \
    PAYMENT_DRIVER=iyzico

RUN composer dump-autoload --no-dev --optimize --no-interaction \
    && php artisan filament:assets \
    && chmod +x docker/start.sh \
    && rm -rf public/storage && ln -s /app/storage/app/public public/storage

EXPOSE 8080
ENTRYPOINT []
CMD ["/app/docker/start.sh"]
