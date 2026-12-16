# syntax=docker/dockerfile:1

# PHP runtime shared by every PHP stage: FrankenPHP with the extensions we need.
FROM dunglas/frankenphp:1.14.1-php8.5 AS php-base
# zip reads the RÚIAN archives, brotli compresses the stored vector tiles, pcntl builds them in parallel.
RUN install-php-extensions brotli pcntl pdo_pgsql zip
# pmtiles cuts the basemap of the okres out of a Protomaps build.
ARG TARGETARCH
ARG PMTILES_VERSION=1.31.2
RUN case "$TARGETARCH" in \
        amd64) arch=x86_64 sha=3ed7dbf4ec2e6dfe5e25b6f70d1ffc932729f93c86db353bf514dd71010a312f ;; \
        arm64) arch=arm64 sha=f8bd47e7ea866863489cad588fbaf2f31f42e5821f7a03f009b3769f05801cb1 ;; \
        *) echo "unsupported architecture $TARGETARCH" && exit 1 ;; \
    esac \
    && curl -fsSLo /tmp/pmtiles.tar.gz \
        "https://github.com/protomaps/go-pmtiles/releases/download/v${PMTILES_VERSION}/go-pmtiles_${PMTILES_VERSION}_Linux_${arch}.tar.gz" \
    && echo "$sha  /tmp/pmtiles.tar.gz" | sha256sum -c - \
    && tar -xzf /tmp/pmtiles.tar.gz -C /usr/local/bin pmtiles \
    && rm /tmp/pmtiles.tar.gz
WORKDIR /app

# Development tools: PHP CLI with Composer. The repository is bind mounted at /app.
FROM php-base AS tools
RUN apt-get update \
    && apt-get install --no-install-recommends -y git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer
RUN git config --system --add safe.directory /app

# Production PHP dependencies and an optimised autoloader.
FROM tools AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY bin bin
COPY config config
COPY public/index.php public/index.php
COPY src src
RUN composer dump-autoload --no-dev --classmap-authoritative

# Frontend bundle.
FROM node:26.13-slim AS frontend
WORKDIR /frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --ignore-scripts
COPY frontend ./
RUN npm run build && node scripts/precompress.mjs

# The web app: FrankenPHP in worker mode serving the API and the built frontend.
FROM php-base AS app
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=vendor /app /app
COPY --from=frontend /frontend/dist /app/public
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/app-entrypoint.sh /usr/local/bin/app-entrypoint
ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# The scheduler: the same app image running console commands with supercronic.
FROM app AS scheduler
ARG TARGETARCH
ARG SUPERCRONIC_VERSION=v0.2.52
RUN case "$TARGETARCH" in \
        amd64) sha=e618162b8c48b42027460defcfebf68349011c99c65e263a9965623a035be48f ;; \
        arm64) sha=24b5a952bd025cb4d49f900b9c68e3d7c525e155296b08457cb9bc6514be2a1d ;; \
        *) echo "unsupported architecture $TARGETARCH" && exit 1 ;; \
    esac \
    && curl -fsSLo /usr/local/bin/supercronic \
        "https://github.com/aptible/supercronic/releases/download/${SUPERCRONIC_VERSION}/supercronic-linux-${TARGETARCH}" \
    && echo "$sha  /usr/local/bin/supercronic" | sha256sum -c - \
    && chmod +x /usr/local/bin/supercronic
COPY docker/scheduler/crontab /app/docker/scheduler/crontab
# The base image checks Caddy's admin endpoint, which the scheduler does not run.
HEALTHCHECK NONE
ENTRYPOINT []
CMD ["supercronic", "-passthrough-logs", "/app/docker/scheduler/crontab"]

# The API as a container on Vercel, the service `api` in vercel.json. The CDN of Vercel serves the
# frontend and the map files, see deploy/vercel/map.sh. Migrations do not run at the start, because
# instances start and stop with the traffic.
FROM app AS vercel
# Only the proxy of Vercel reaches the container, and it overwrites X-Forwarded-For.
ENV TRUSTED_PROXIES="0.0.0.0/0 ::/0"
ENTRYPOINT []
CMD ["sh", "-c", "SERVER_NAME=:${PORT:-80} exec frankenphp run --config /etc/frankenphp/Caddyfile"]
