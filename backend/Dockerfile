# Stage 1: Dependencias determinísticas desde lockfile
FROM composer:2.8.8 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

# Stage 2: Runtime mínimo Cloud-Ready (no-root, SIGTERM, healthcheck)
FROM php:8.3.17-cli-alpine AS runtime
WORKDIR /var/www/html

RUN docker-php-ext-install pdo_mysql pcntl \
    && addgroup -g 10001 -S sysell \
    && adduser -u 10001 -S sysell -G sysell

COPY --chown=10001:10001 app/ ./app/
COPY --chown=10001:10001 public/ ./public/
COPY --from=vendor --chown=10001:10001 /app/vendor/ ./vendor/

USER 10001
EXPOSE 8000
STOPSIGNAL SIGTERM

HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=3 \
  CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/api/v1/health/live') === false ? 1 : 0);"

CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/index.php"]
