# Stage 1: PHP + Composer dependencies
FROM php:8.3-apache AS php_base

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    unzip \
    git \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libsqlite3-dev \
    libpq-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_sqlite \
        pdo_pgsql \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        intl \
        zip \
        opcache \
    && a2enmod rewrite headers \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Create non-root user UID 1000 for Hugging Face Spaces compatibility
RUN useradd -m -u 1000 user \
    && sed -ri 's/^Listen 80$/Listen 7860/' /etc/apache2/ports.conf \
    && sed -ri 's/www-data/user/g' /etc/apache2/envvars \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chown -R 1000:1000 /var/run/apache2 /var/lock/apache2 /var/log/apache2

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/99-custom.ini
COPY docker/mpm_prefork.conf /etc/apache2/mods-available/mpm_prefork.conf

ENV APACHE_RUN_USER=user \
    APACHE_RUN_GROUP=user \
    APACHE_PID_FILE=/tmp/apache2/apache2.pid \
    APACHE_RUN_DIR=/tmp/apache2 \
    APACHE_LOCK_DIR=/tmp/apache2/lock \
    APACHE_LOG_DIR=/tmp/apache2/log \
    PORT=7860

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --optimize-autoloader

COPY . .

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && php artisan package:discover --ansi \
    && php artisan filament:assets --ansi

# Stage 2: Build Vite / Tailwind CSS v4 frontend assets
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY app ./app
COPY --from=php_base /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN npm run build

# Stage 3: Final production image with pre-seeded portfolio demo data
FROM php_base AS final

COPY --from=assets /app/public/build ./public/build

# Pre-seed SQLite database & Unsplash product media at build time for instant cold starts
RUN mkdir -p /opt/demo-seed/public /tmp/apache2/lock /tmp/apache2/log \
    && touch /var/www/html/database/database.sqlite \
    && APP_ENV=local \
       APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
       DB_CONNECTION=sqlite \
       DB_DATABASE=/var/www/html/database/database.sqlite \
       CACHE_STORE=array \
       SESSION_DRIVER=array \
       QUEUE_CONNECTION=sync \
       FILESYSTEM_DISK=local \
       php artisan migrate --force --no-interaction \
    && APP_ENV=local \
       APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
       DB_CONNECTION=sqlite \
       DB_DATABASE=/var/www/html/database/database.sqlite \
       CACHE_STORE=array \
       SESSION_DRIVER=array \
       QUEUE_CONNECTION=sync \
       FILESYSTEM_DISK=local \
       php artisan db:seed --force --no-interaction \
    && cp /var/www/html/database/database.sqlite /opt/demo-seed/database.sqlite \
    && cp -a /var/www/html/storage/app/public/. /opt/demo-seed/public/ \
    && rm -f /var/www/html/storage/logs/*.log \
    && chown -R 1000:1000 /var/www/html /opt/demo-seed /tmp/apache2 /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf \
    && chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database /tmp/apache2

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

USER 1000

EXPOSE 7860

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
