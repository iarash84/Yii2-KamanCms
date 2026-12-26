FROM node:24-alpine AS frontend-assets

WORKDIR /app
COPY package.json package-lock.json ./
COPY apps/yii3 ./apps/yii3
RUN npm ci && npm run build

FROM composer:2 AS php-dependencies

WORKDIR /app
COPY apps/yii3/composer.json apps/yii3/composer.lock ./apps/yii3/
RUN composer install \
    --working-dir=apps/yii3 \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-req=ext-intl \
    --ignore-platform-req=ext-pdo_mysql

FROM php:8.2-apache-bookworm AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd intl mbstring opcache pdo_mysql zip \
    && a2enmod expires headers rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . .
COPY --from=php-dependencies /app/apps/yii3/vendor ./apps/yii3/vendor
COPY --from=frontend-assets /app/apps/yii3/public/assets/copied/css/app.css ./apps/yii3/public/assets/copied/css/app.css
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

ENV APP_ENV=prod \
    APP_ENV_FILE=/var/www/html/apps/yii3/storage/config/.env \
    INSTALL_LOCK_FILE=/var/www/html/apps/yii3/storage/config/.install.lock

RUN mkdir -p \
        apps/yii3/runtime \
        apps/yii3/public/assets \
        apps/yii3/public/upload \
        apps/yii3/storage/config \
        apps/yii3/storage/resumes \
        apps/yii3/storage/analytics-queue \
    && chown -R www-data:www-data \
        apps/yii3/runtime \
        apps/yii3/public/assets \
        apps/yii3/public/upload \
        apps/yii3/storage

VOLUME ["/var/www/html/apps/yii3/storage", "/var/www/html/apps/yii3/public/upload"]
EXPOSE 80
