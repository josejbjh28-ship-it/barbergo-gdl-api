# BARBER SHOP SaaS Multi-Inquilino (Creado por ARC-FORT / ARC_FORT)

## Instalación en XAMPP / Laravel 10-11 (PHP 8.2+)

1. Crea un proyecto Laravel limpio o coloca estos archivos sobre tu instalación:
   `composer create-project laravel/laravel barbershop-saas`
2. Copia el contenido de este paquete respetando las rutas (`app/`, `database/`, `resources/views/`, `routes/web.php`).
3. Registra el alias del middleware en `bootstrap/app.php` (Laravel 11) o `app/Http/Kernel.php` (Laravel 10):
   `'tenant.role' => \App\Http\Middleware\TenantAndRoleMiddleware::class,`
4. Configura tu base de datos MySQL en `.env` (`DB_DATABASE=barbershop_saas`) y ejecuta:
   `php artisan migrate:fresh --seed`
5. Crea los directorios de subida pública:
   `mkdir -p public/uploads/logos public/uploads/productos public/uploads/galeria public/uploads/perfiles`

## Credenciales Iniciales (Contraseña: `password`)
- **Dueño del Software:** `dueno@softwarebarbers.com`
- **Superadmin (Barbería BARB01):** `superadmin@barb01.com`
- **Barbero Empleado (BARB01):** `barbero@barb01.com`
- **Cliente (BARB01):** `cliente@barb01.com`
