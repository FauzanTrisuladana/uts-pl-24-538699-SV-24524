# ==============================================================================
# TAHAP 1: BUILDER (Tahap Membangun - Image Dikunci dengan Digest)
# ==============================================================================
FROM dunglas/frankenphp:1-php8.4-alpine@sha256:f81693fa548684eb12964eeab78d86325b75c5cd91289c09ffc4dd4404a641e5 AS builder

COPY --from=composer:2@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist \
    --no-autoloader

COPY . /app

RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --optimize --no-dev --no-scripts


# ==============================================================================
# TAHAP 2: RUNNER (Image Alpine Ramping, Non-Root www-data)
# ==============================================================================
FROM dunglas/frankenphp:1-php8.4-alpine@sha256:f81693fa548684eb12964eeab78d86325b75c5cd91289c09ffc4dd4404a641e5 AS runner

RUN install-php-extensions \
    pdo_mysql \
    gd \
    intl \
    zip \
    bcmath \
    opcache \
    curl

WORKDIR /app

COPY --chown=www-data:www-data --from=builder /app /app

RUN mkdir -p /data/caddy /config/caddy /app/storage /app/bootstrap/cache \
    && rm -f /app/bootstrap/cache/*.php \
    && chown -R www-data:www-data /data/caddy /config/caddy /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

USER www-data

HEALTHCHECK --interval=5s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -f http://127.0.0.1/health || exit 1

EXPOSE 80

CMD ["frankenphp", "php-server", "--root", "public/"]
