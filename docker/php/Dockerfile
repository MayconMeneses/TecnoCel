# Imagem de desenvolvimento do Tecnocel (T-03): PHP 8.5 FPM com as extensoes do Laravel 13 e PostgreSQL.
FROM php:8.5-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype-dev \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip gd pcntl bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-tecnocel.ini
COPY docker/php/entrypoint.sh /usr/local/bin/tecnocel-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/tecnocel-entrypoint && chmod +x /usr/local/bin/tecnocel-entrypoint

ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME=/tmp/composer
WORKDIR /var/www/html
ENTRYPOINT ["tecnocel-entrypoint"]
CMD ["php-fpm"]
