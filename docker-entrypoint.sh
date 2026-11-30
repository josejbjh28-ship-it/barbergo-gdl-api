#!/bin/sh
set -e

# Asegurar directorios de almacenamiento y subidas
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs
mkdir -p public/uploads/logos public/uploads/productos public/uploads/servicios public/uploads/galeria public/uploads/perfiles
chmod -R 775 storage bootstrap/cache public/uploads

# Ejecutar migraciones en producción
php artisan migrate --force

# Si la base de datos está vacía (primer despliegue en Railway), cargar datos iniciales
USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();" 2>/dev/null || echo "1")
if [ "$USER_COUNT" = "0" ]; then
    echo "Base de datos vacía detectada: ejecutando seeder inicial..."
    php artisan db:seed --force
fi

php artisan config:clear
php artisan route:clear
php artisan view:clear

PORT_TO_USE="${PORT:-8080}"
echo "Iniciando BarberGO GDL API en 0.0.0.0:${PORT_TO_USE}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT_TO_USE}"
