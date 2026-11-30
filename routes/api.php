<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarberiaController;
use App\Http\Controllers\Api\BarberoController;
use App\Http\Controllers\Api\CitaController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HorarioController;
use App\Http\Controllers\Api\ImagenController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\PublicCatalogController;
use App\Http\Controllers\Api\ResenaController;
use App\Http\Controllers\Api\ServicioController;
use App\Http\Controllers\Api\SuscripcionController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - BarberGO GDL / ARC-FORT SaaS (RESTful API v1)
|--------------------------------------------------------------------------
|
| API RESTful v1 con autenticación mediante JWT (HS256 con expiración y revocación),
| Guards de autorización por roles, aislamiento multi-inquilino, respuestas JSON
| uniformes e integración externa de imágenes con Cloudinary.
|
*/

Route::prefix('v1')->group(function () {

    // ----------------------------------------------------------------------
    // 1. ENDPOINTS PÚBLICOS (sin autenticación)
    // ----------------------------------------------------------------------
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'status' => 'OK',
            'app' => 'BarberGO GDL - ARC_FORT SaaS API',
            'version' => '1.1.0',
            'api_version' => 'v1',
            'auth' => 'JWT (HS256)',
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // Catálogo público para el Frontend Cliente (Actividad 4.3: Inicio, Servicios, Barberos, Contacto)
    Route::prefix('public')->group(function () {
        Route::get('/barberia', [PublicCatalogController::class, 'barberia'])->name('api.public.barberia');
        Route::get('/servicios', [PublicCatalogController::class, 'servicios'])->name('api.public.servicios');
        Route::get('/barberos', [PublicCatalogController::class, 'barberos'])->name('api.public.barberos');
        Route::get('/productos', [PublicCatalogController::class, 'productos'])->name('api.public.productos');
    });

    // Autenticación pública de Clientes y General (emite JWT)
    Route::post('/auth/login', [AuthController::class, 'login'])->name('api.auth.login');
    Route::post('/auth/register', [AuthController::class, 'register'])->name('api.auth.register');
    Route::post('/auth/google', [AuthController::class, 'googleLogin'])->name('api.auth.google');

    // Autenticación exclusiva del Área Administrativa (Niveles 1, 2 y 3)
    Route::post('/admin/auth/login', [AuthController::class, 'adminLogin'])->name('api.admin.auth.login');

    // Webhook asíncrono para WhatsApp (Evolution API)
    Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'handle'])->name('api.webhook.whatsapp');

    // ----------------------------------------------------------------------
    // 2. ENDPOINTS PROTEGIDOS POR GUARD JWT + ROLES (TOKEN BEARER)
    // ----------------------------------------------------------------------
    Route::middleware(['jwt.auth', 'tenant.role'])->group(function () {

        // Sesión y usuario actual (Clientes y Admin)
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::get('/user', [AuthController::class, 'me']); // Alias retrocompatible

        // Aliases explícitos de sesión administrativa (Actividad 4.1)
        Route::post('/admin/auth/logout', [AuthController::class, 'logout'])->name('api.admin.auth.logout');
        Route::get('/admin/auth/me', [AuthController::class, 'me'])->name('api.admin.auth.me');

        // Dashboard administrativo (Actividad 4.2)
        Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('api.admin.dashboard');

        // Perfil del usuario / cliente + Fotografía externa en Cloudinary
        Route::get('/perfil', [PerfilController::class, 'show'])->name('api.perfil.show');
        Route::put('/perfil', [PerfilController::class, 'update'])->name('api.perfil.update');
        Route::post('/perfil/foto', [PerfilController::class, 'updateFoto'])->name('api.perfil.foto');

        // Notificaciones del cliente (Actividad 4.3)
        Route::get('/cliente/notificaciones', [CitaController::class, 'notificacionesCliente'])->name('api.cliente.notificaciones');

        // Gestión de Imágenes Externas (Cloudinary: subir, consultar, reemplazar, eliminar)
        Route::get('/imagenes', [ImagenController::class, 'index'])->name('api.imagenes.index');
        Route::post('/imagenes', [ImagenController::class, 'store'])->name('api.imagenes.store');
        Route::get('/imagenes/{id}', [ImagenController::class, 'show'])->name('api.imagenes.show');
        Route::post('/imagenes/{id}/reemplazar', [ImagenController::class, 'replace'])->name('api.imagenes.replace');
        Route::delete('/imagenes/{id}', [ImagenController::class, 'destroy'])->name('api.imagenes.destroy');

        // Administración de Usuarios, Roles y Activar/Desactivar (Actividades 4.1 y 4.2)
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('api.usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('api.usuarios.store');
        Route::get('/usuarios/{id}', [UsuarioController::class, 'show'])->name('api.usuarios.show');
        Route::put('/usuarios/{id}', [UsuarioController::class, 'update'])->name('api.usuarios.update');
        Route::patch('/usuarios/{id}/rol', [UsuarioController::class, 'asignarRol'])->name('api.usuarios.rol');
        Route::patch('/usuarios/{id}/activo', [UsuarioController::class, 'toggleActivo'])->name('api.usuarios.activo');
        Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy'])->name('api.usuarios.destroy');

        // Barberías
        Route::get('/barberias', [BarberiaController::class, 'index'])->name('api.barberias.index');
        Route::post('/barberias', [BarberiaController::class, 'store'])->name('api.barberias.store');
        Route::get('/barberias/{id}', [BarberiaController::class, 'show'])->name('api.barberias.show');
        Route::put('/barberias/{id}', [BarberiaController::class, 'update'])->name('api.barberias.update');
        Route::patch('/barberias/{id}/estado', [BarberiaController::class, 'toggleEstado'])->name('api.barberias.estado');
        Route::delete('/barberias/{id}', [BarberiaController::class, 'destroy'])->name('api.barberias.destroy');
        Route::post('/barberias/vincular', [BarberiaController::class, 'vincular'])->name('api.barberias.vincular');

        // Barberos
        Route::get('/barberos', [BarberoController::class, 'index'])->name('api.barberos.index');
        Route::post('/barberos', [BarberoController::class, 'store'])->name('api.barberos.store');
        Route::get('/barberos/{id}', [BarberoController::class, 'show'])->name('api.barberos.show');
        Route::put('/barberos/{id}', [BarberoController::class, 'update'])->name('api.barberos.update');
        Route::delete('/barberos/{id}', [BarberoController::class, 'destroy'])->name('api.barberos.destroy');

        // Servicios
        Route::get('/servicios', [ServicioController::class, 'index'])->name('api.servicios.index');
        Route::post('/servicios', [ServicioController::class, 'store'])->name('api.servicios.store');
        Route::get('/servicios/{id}', [ServicioController::class, 'show'])->name('api.servicios.show');
        Route::put('/servicios/{id}', [ServicioController::class, 'update'])->name('api.servicios.update');
        Route::delete('/servicios/{id}', [ServicioController::class, 'destroy'])->name('api.servicios.destroy');

        // Productos
        Route::get('/productos', [ProductoController::class, 'index'])->name('api.productos.index');
        Route::post('/productos', [ProductoController::class, 'store'])->name('api.productos.store');
        Route::get('/productos/{id}', [ProductoController::class, 'show'])->name('api.productos.show');
        Route::put('/productos/{id}', [ProductoController::class, 'update'])->name('api.productos.update');
        Route::delete('/productos/{id}', [ProductoController::class, 'destroy'])->name('api.productos.destroy');

        // Horarios
        Route::get('/horarios', [HorarioController::class, 'index'])->name('api.horarios.index');
        Route::post('/horarios', [HorarioController::class, 'store'])->name('api.horarios.store');
        Route::delete('/horarios/{id}', [HorarioController::class, 'destroy'])->name('api.horarios.destroy');

        // Citas (incluye disponibilidad real, reserva con 1 o varios servicios, reprogramación y cancelación)
        Route::get('/citas/disponibilidad', [CitaController::class, 'disponibilidad'])->name('api.citas.disponibilidad');
        Route::get('/citas', [CitaController::class, 'index'])->name('api.citas.index');
        Route::post('/citas', [CitaController::class, 'store'])->name('api.citas.store');
        Route::get('/citas/{id}', [CitaController::class, 'show'])->name('api.citas.show');
        Route::put('/citas/{id}', [CitaController::class, 'update'])->name('api.citas.update');
        Route::patch('/citas/{id}/estado', [CitaController::class, 'updateEstado'])->name('api.citas.estado');
        Route::post('/citas/{id}/cancelar', [CitaController::class, 'cancelar'])->name('api.citas.cancelar');

        // Reseñas
        Route::get('/resenas', [ResenaController::class, 'index'])->name('api.resenas.index');
        Route::post('/resenas', [ResenaController::class, 'store'])->name('api.resenas.store');

        // Suscripciones
        Route::get('/suscripciones', [SuscripcionController::class, 'index'])->name('api.suscripciones.index');
        Route::put('/suscripciones/{barberia_id}', [SuscripcionController::class, 'update'])->name('api.suscripciones.update');
    });
});
