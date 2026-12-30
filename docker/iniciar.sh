#!/bin/sh
# Prepara la configuración con las variables del contenedor y arranca el servicio.
set -e
cd /var/www/html
# Solo en tu PC: crea la clave de la aplicación la primera vez. En el servidor va en .env.
if [ -z "$APP_KEY" ] && [ "$APP_ENV" = "local" ]; then
    [ -s storage/app/clave_local ] || php artisan key:generate --show --no-ansi > storage/app/clave_local
    APP_KEY="$(cat storage/app/clave_local)"
    export APP_KEY
fi
php artisan package:discover --quiet
php artisan config:cache --quiet
php artisan route:cache --quiet
if [ "$1" = "apache2-foreground" ]; then
    php artisan view:cache --quiet
fi
exec "$@"
