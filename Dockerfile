# syntax=docker/dockerfile:1.7

##############################################
# Frontend build stage                       #
##############################################
FROM node:20-bookworm AS node-build
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources ./resources
COPY dev ./dev
COPY public ./public
COPY tsconfig.json ./

RUN rm -rf public/dist \
    && npm run production

##############################################
# Application stage                          #
##############################################
FROM php:8.2-fpm-bookworm AS app

ENV APP_ENV=production \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=file \
    CACHE_DRIVER=file \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        nginx \
        supervisor \
        git \
        unzip \
        curl \
        ca-certificates \
        build-essential \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libldap2-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libxml2-dev \
        libzip-dev \
        pkg-config; \
    multiarch="$(dpkg-architecture --query DEB_BUILD_MULTIARCH)"; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-configure ldap --with-libdir="lib/${multiarch}/"; \
    docker-php-ext-install -j"$(nproc)" \
        gd \
        intl \
        ldap \
        mbstring \
        mysqli \
        opcache \
        pdo_mysql \
        pdo_pgsql \
        zip; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false \
        build-essential \
        pkg-config; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY composer.json composer.lock artisan ./
COPY app ./app
COPY bootstrap ./bootstrap
COPY database ./database
COPY routes ./routes
COPY lang ./lang

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --classmap-authoritative \
    --no-scripts

COPY . .

RUN rm -rf public/dist \
    && if [ -d public/uploads ]; then find public/uploads -mindepth 1 -maxdepth 1 -print0 | xargs -0r rm -rf; fi \
    && mkdir -p bootstrap/cache \
    && mkdir -p storage/app/public \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
    && mkdir -p storage/logs \
    && mkdir -p public/uploads \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data bootstrap/cache storage public/uploads

COPY --from=node-build /app/public/dist ./public/dist

RUN sed -i 's/^;*clear_env = .*/clear_env = no/' /usr/local/etc/php-fpm.d/www.conf \
    && mkdir -p /run/php \
    && rm -f /etc/nginx/sites-enabled/default /etc/nginx/sites-available/default

COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

EXPOSE 8080


CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
