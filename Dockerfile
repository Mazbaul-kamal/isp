FROM node:24-bookworm-slim AS assets
WORKDIR /srv/app
COPY package*.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.5-fpm-bookworm AS app
WORKDIR /var/www/html
RUN apt-get update && apt-get install -y --no-install-recommends \
        default-mysql-client unzip libfreetype6-dev libjpeg62-turbo-dev libpng-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd pcntl pdo_mysql sockets zip \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=16M\npost_max_size=20M\nmemory_limit=256M\n' > "$PHP_INI_DIR/conf.d/isp.ini"
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.* ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-scripts --no-autoloader --no-interaction
COPY app ./app
COPY artisan .
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY lang ./lang
COPY public ./public
COPY resources ./resources
COPY routes ./routes
COPY --from=assets /srv/app/public/build ./public/build
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/app/backups \
        storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && ln -s ../storage/app/public public/storage \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction \
    && composer check-platform-reqs --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["php-fpm"]

FROM nginx:stable-alpine AS web
COPY --from=app /var/www/html/public /var/www/html/public
COPY docs/deployment/nginx.conf /etc/nginx/conf.d/default.conf
