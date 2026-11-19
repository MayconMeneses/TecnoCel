# Imagem de desenvolvimento do Tecnocel (T-03): PHP 8.5 FPM com as extensoes do Laravel 13 e PostgreSQL.
FROM php:8.5-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-freetype --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip gd exif pcntl bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-tecnocel.ini
COPY docker/php/entrypoint.sh /usr/local/bin/tecnocel-entrypoint
# Disco privado das fotos das OS e vendor (volumes nomeados); o volume novo herda o dono www-data destas pastas
RUN mkdir -p /var/lib/tecnocel/attachments /var/www/html/vendor \
    && chown -R www-data:www-data /var/lib/tecnocel/attachments /var/www/html/vendor
RUN sed -i 's/\r$//' /usr/local/bin/tecnocel-entrypoint && chmod +x /usr/local/bin/tecnocel-entrypoint

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /var/www/html
# Sem root no conteiner (Trivy DS-0002, lote 6.2): PHP-FPM, worker, scheduler e migrations rodam como www-data.
USER www-data
ENTRYPOINT ["tecnocel-entrypoint"]
CMD ["php-fpm"]
