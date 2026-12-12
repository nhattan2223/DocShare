FROM php:8.3-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
      nginx supervisor gettext-base curl unzip git \
      libreoffice-writer libreoffice-impress poppler-utils \
      fonts-liberation fonts-dejavu fonts-noto-core \
      libzip-dev libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j2 gd pdo_mysql zip opcache \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize \
 && mkdir -p storage/app/tmp storage/framework/cache storage/framework/sessions storage/framework/views \
 && chown -R www-data:www-data storage bootstrap/cache

COPY docker/nginx.conf.template /etc/nginx/nginx.conf.template
COPY docker/supervisord.conf    /etc/supervisor/conf.d/app.conf
COPY docker/php.ini             /usr/local/etc/php/conf.d/app.ini
COPY docker/www.conf            /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/start.sh            /start.sh
RUN chmod +x /start.sh
CMD ["/start.sh"]
