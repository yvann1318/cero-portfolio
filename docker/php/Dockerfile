FROM php:8.4-apache

RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg62-turbo-dev libwebp-dev $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd pdo_mysql \
    && pecl install xdebug-3.5.3 \
    && docker-php-ext-enable xdebug \
    && a2enmod rewrite deflate expires \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
