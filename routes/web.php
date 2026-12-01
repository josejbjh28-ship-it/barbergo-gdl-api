<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\SuperadminController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('login'));

// Autenticación pública
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Páginas Legales
Route::view('/terminos-de-uso', 'legal.terminos')->name('legal.terminos');
Route::view('/aviso-de-privacidad', 'legal.privacidad')->name('legal.privacidad');

// Vinculación por código (Cliente nuevo sin barbería)
Route::middleware(['auth', 'tenant.role:cliente'])->group(function () {
    Route::get('/vincular-barberia', [AuthController::class, 'showVincularCodigo'])->name('cliente.vincular');
    Route::post('/vincular-barberia', [AuthController::class, 'vincularCodigo'])->name('cliente.vincular.post');
});

// 1. DUEÑO DEL SOFTWARE
Route::middleware(['auth', 'tenant.role:dueno_software'])->prefix('dueno')->name('dueno.')->group(function () {
    Route::get('/dashboard', [TenantController::class, 'dashboard'])->name('dashboard');
    Route::post('/barberias', [TenantController::class, 'store'])->name('barberias.store');
    Route::put('/barberias/{id}', [TenantController::class, 'update'])->name('barberias.update');
    Route::post('/barberias/{id}/estado', [TenantController::class, 'toggleEstado'])->name('barberias.estado');
    Route::delete('/barberias/{id}', [TenantController::class, 'destroy'])->name('barberias.destroy');
});

// 2. SUPERADMIN (Dueño de Barbería)
Route::middleware(['auth', 'tenant.role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/dashboard', [SuperadminController::class, 'dashboard'])->name('dashboard');
    Route::post('/regenerar-codigo', [SuperadminController::class, 'regenerarCodigo'])->name('codigo.regenerar');
    Route::post('/branding', [SuperadminController::class, 'updateBranding'])->name('branding.update');
    Route::post('/barberos', [SuperadminController::class, 'storeBarbero'])->name('barberos.store');
    Route::put('/barberos/{id}', [SuperadminController::class, 'updateBarbero'])->name('barberos.update');
    Route::delete('/barberos/{id}', [SuperadminController::class, 'destroyBarbero'])->name('barberos.destroy');
    Route::post('/servicios', [SuperadminController::class, 'storeServicio'])->name('servicios.store');
    Route::put('/servicios/{id}', [SuperadminController::class, 'updateServicio'])->name('servicios.update');
    Route::delete('/servicios/{id}', [SuperadminController::class, 'destroyServicio'])->name('servicios.destroy');
    Route::post('/productos', [SuperadminController::class, 'storeProducto'])->name('productos.store');
    Route::put('/productos/{id}', [SuperadminController::class, 'updateProducto'])->name('productos.update');
    Route::delete('/productos/{id}', [SuperadminController::class, 'destroyProducto'])->name('productos.destroy');

    // Conexión WhatsApp Barbería Oficial
    Route::get('/whatsapp/qr', [\App\Http\Controllers\WhatsAppConnectionController::class, 'qrBarberia'])->name('whatsapp.qr');
    Route::get('/whatsapp/estado', [\App\Http\Controllers\WhatsAppConnectionController::class, 'estado'])->defaults('tipo', 'barberia')->name('whatsapp.estado');
    Route::post('/whatsapp/desconectar', [\App\Http\Controllers\WhatsAppConnectionController::class, 'desconectar'])->defaults('tipo', 'barberia')->name('whatsapp.desconectar');
    Route::post('/whatsapp/configurar', [\App\Http\Controllers\WhatsAppConnectionController::class, 'guardarConfiguracion'])->name('whatsapp.configurar');
    Route::get('/whatsapp/test', [\App\Http\Controllers\WhatsAppConnectionController::class, 'probarConexion'])->name('whatsapp.test');
});

// 3. BARBERO (Admin y Superadmin comparten agenda personal)
Route::middleware(['auth', 'tenant.role:superadmin,admin'])->prefix('barbero')->name('barbero.')->group(function () {
    Route::get('/citas', [CitaController::class, 'indexBarbero'])->name('citas');
    Route::post('/citas/{id}/estado', [CitaController::class, 'cambiarEstado'])->name('citas.estado');
    Route::post('/citas/presencial', [CitaController::class, 'registrarCitaPresencial'])->name('citas.presencial');
    Route::post('/horarios-semanales', [CitaController::class, 'guardarHorarioSemanal'])->name('horarios.semanales');
    Route::post('/bloqueos', [CitaController::class, 'storeBloqueo'])->name('bloqueos.store');
    Route::delete('/bloqueos/{id}', [CitaController::class, 'destroyBloqueo'])->name('bloqueos.destroy');
    Route::post('/horarios', [CitaController::class, 'storeHorario'])->name('horarios.store');
    Route::delete('/horarios/{id}', [CitaController::class, 'destroyHorario'])->name('horarios.destroy');
    Route::post('/galeria', [CitaController::class, 'uploadGaleria'])->name('galeria.store');
    Route::delete('/galeria/{id}', [CitaController::class, 'destroyGaleria'])->name('galeria.destroy');
    Route::post('/foto', [CitaController::class, 'updateFoto'])->name('foto.update');

    // Conexión WhatsApp Personal del Barbero
    Route::get('/whatsapp/qr', [\App\Http\Controllers\WhatsAppConnectionController::class, 'qrBarbero'])->name('whatsapp.qr');
    Route::get('/whatsapp/estado', [\App\Http\Controllers\WhatsAppConnectionController::class, 'estado'])->defaults('tipo', 'barbero')->name('whatsapp.estado');
    Route::post('/whatsapp/desconectar', [\App\Http\Controllers\WhatsAppConnectionController::class, 'desconectar'])->defaults('tipo', 'barbero')->name('whatsapp.desconectar');
});

// 4. CLIENTE (6 Pestañas)
Route::middleware(['auth', 'tenant.role:cliente'])->prefix('cliente')->name('cliente.')->group(function () {
    Route::get('/inicio', [ClienteController::class, 'inicio'])->name('inicio');
    Route::get('/agendar', [ClienteController::class, 'agendarForm'])->name('agendar');
    Route::get('/agendar/turnos', [ClienteController::class, 'consultarTurnosDisponibles'])->name('agendar.turnos');
    Route::post('/agendar', [ClienteController::class, 'agendarStore'])->name('agendar.store');
    Route::get('/mis-citas', [ClienteController::class, 'misCitas'])->name('citas');
    Route::post('/mis-citas/{id}/cancelar', [ClienteController::class, 'cancelarCita'])->name('citas.cancelar');
    Route::delete('/mis-citas/limpiar/canceladas', [ClienteController::class, 'limpiarCanceladas'])->name('citas.limpiar-canceladas');
    Route::delete('/mis-citas/{id}', [ClienteController::class, 'eliminarCita'])->name('citas.eliminar');
    Route::post('/mis-citas/{id}/resena', [ClienteController::class, 'storeResena'])->name('citas.resena');
    Route::get('/productos', [ClienteController::class, 'productos'])->name('productos');
    Route::get('/contacto', [ClienteController::class, 'contacto'])->name('contacto');
    Route::get('/perfil', [ClienteController::class, 'perfil'])->name('perfil');
    Route::post('/perfil', [ClienteController::class, 'updatePerfil'])->name('perfil.update');
    Route::post('/perfil/desvincular-barberia', [ClienteController::class, 'desvincularBarberia'])->name('perfil.desvincular');
});
