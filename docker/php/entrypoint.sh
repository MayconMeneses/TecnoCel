#!/bin/sh
# Instala as dependencias PHP na primeira subida (vendor fica em volume nomeado, D-18).
set -e
cd /var/www/html
if [ -f composer.json ] && [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ugo+rwX storage bootstrap/cache 2>/dev/null || true
exec docker-php-entrypoint "$@"
