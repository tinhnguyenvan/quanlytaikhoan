# Giao diện
FROM node:24-alpine AS assets
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# Thư viện PHP
FROM composer:2 AS vendor
WORKDIR /src
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative
# File trên máy có thể chỉ chủ máy đọc được (600), còn app chạy bằng www-data.
RUN chmod -R a+rX .

# App: FrankenPHP là web server và PHP trong cùng một tiến trình
FROM dunglas/frankenphp:1-php8.4
RUN install-php-extensions opcache pcntl && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /app
COPY --from=vendor /src /app
COPY --from=assets /src/public/build /app/public/build
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod 755 /entrypoint.sh \
    && mkdir -p /vault storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data /vault /data /config storage bootstrap/cache \
    && chmod 700 /vault
ENV SERVER_NAME=:8080
USER www-data
EXPOSE 8080
VOLUME /vault
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s CMD curl -fsS http://127.0.0.1:8080/up || exit 1
ENTRYPOINT ["/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
