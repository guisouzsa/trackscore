# Track Score — imagem de produção (Render). PHP 8.2 + Apache, assets do Vite compilados no build.

# ---- 1) assets (Vite) ----
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ---- 2) aplicação ----
FROM php:8.2-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libzip-dev libicu-dev libpng-dev libjpeg-dev libwebp-dev unzip git \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql pdo_mysql pgsql zip intl gd opcache bcmath \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

# Apache serve /public e escuta na porta que o Render informa em $PORT (padrão 10000).
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/trackscore.conf \
 && a2enconf trackscore \
 && printf 'opcache.enable=1\nopcache.validate_timestamps=0\nopcache.memory_consumption=128\nupload_max_filesize=6M\npost_max_size=8M\nexpose_php=0\n' > /usr/local/etc/php/conf.d/trackscore.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-progress

COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev \
 && php artisan package:discover --ansi \
 && chmod +x docker/entrypoint.sh \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads/avatars public/uploads/banners \
 && chown -R www-data:www-data storage bootstrap/cache public/uploads

EXPOSE 10000
ENTRYPOINT ["docker/entrypoint.sh"]
