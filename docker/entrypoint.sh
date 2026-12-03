#!/bin/sh
# Inicialização do container (Render). Roda a cada subida, com as variáveis de ambiente já disponíveis.
set -e
cd /var/www/html

PORT="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ -z "$APP_KEY" ]; then
    echo "ERRO: defina APP_KEY nas variáveis de ambiente do Render." >&2
    exit 1
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs public/uploads/avatars public/uploads/banners
chown -R www-data:www-data storage bootstrap/cache public/uploads

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Migrações são aditivas. Para desligar: RUN_MIGRATIONS=false
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

exec apache2-foreground
