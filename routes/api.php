<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WhatsAppWebhookController;

/*
|--------------------------------------------------------------------------
| API Routes - Barber Shop SaaS (Creado por ARC-FORT / ARC_FORT)
|--------------------------------------------------------------------------
|
| Aquí se registran los endpoints de la API REST para consumo externo o móvil.
|
*/

Route::prefix('v1')->group(function () {
    // Endpoints públicos
    Route::get('/health', function () {
        return response()->json([
            'status' => 'OK',
            'app' => 'Barber Shop SaaS ARC_FORT',
            'timestamp' => now()->toIso8601String()
        ]);
    });

    // Webhook para recibir mensajes de WhatsApp (Evolution API / Gateway)
Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class,
'handle']);

    // Rutas protegidas (Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', function (Request $request) {
            return $request->user();
        });
    });
});
