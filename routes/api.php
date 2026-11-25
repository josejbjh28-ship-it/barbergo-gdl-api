<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarberiaController;
use App\Http\Controllers\Api\BarberoController;
use App\Http\Controllers\Api\CitaController;
use App\Http\Controllers\Api\HorarioController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ResenaController;
use App\Http\Controllers\Api\ServicioController;
use App\Http\Controllers\Api\SuscripcionController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Barber Shop SaaS (ARC-FORT)
|--------------------------------------------------------------------------
|
| API RESTful v1 completa con autenticación basada en tokens (Laravel Sanctum),
| aislamiento estricto multi-inquilino, códigos de estado HTTP estandarizados
| y control de acceso basado en roles (RBAC).
|
*/

Route::prefix('v1')->group(function () {

    // ----------------------------------------------------------------------
    // 1. ENDPOINTS PÚBLICOS
    // ----------------------------------------------------------------------
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'status' => 'OK',
            'app' => 'Barber Shop SaaS ARC_FORT',
            'version' => '1.0.0',
            'api_version' => 'v1',
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // Autenticación pública
    Route::post('/auth/login', [AuthController::class, 'login'])->name('api.auth.login');
    Route::post('/auth/register', [AuthController::class, 'register'])->name('api.auth.register');

    // Webhook asíncrono para WhatsApp (Evolution API / Gateway)
    Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'handle'])->name('api.webhook.whatsapp');

    // ----------------------------------------------------------------------
    // 2. ENDPOINTS PROTEGIDOS POR SANCTUM (TOKEN BEARER)
    // ----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'tenant.role'])->group(function () {

        // Sesión y usuario actual
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::get('/user', [AuthController::class, 'me']); // Alias retrocompatible

        // Perfil de usuario
        Route::get('/perfil', [PerfilController::class, 'show'])->name('api.perfil.show');
        Route::put('/perfil', [PerfilController::class, 'update'])->name('api.perfil.update');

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

        // Citas
        Route::get('/citas', [CitaController::class, 'index'])->name('api.citas.index');
        Route::post('/citas', [CitaController::class, 'store'])->name('api.citas.store');
        Route::get('/citas/{id}', [CitaController::class, 'show'])->name('api.citas.show');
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
