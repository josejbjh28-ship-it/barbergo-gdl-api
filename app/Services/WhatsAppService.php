<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Envía un mensaje de texto a un número de WhatsApp
     *
     * @param string $numero  Número con código de país (Ej: 5213312345678)
     * @param string $mensaje Texto a enviar
     * @param string $instancia Nombre o código de la barbería (instancia)
     * @return bool
     */
    public static function enviarTexto(string $numero, string $mensaje, string $instancia = 'default'): bool
    {
        $baseUrl = rtrim(trim(env('WHATSAPP_API_URL', 'https://evolution-api-production-88374dab.up.railway.app')), '/');
        $apiKey  = env('WHATSAPP_API_KEY', 'CCD9DD90EC9E-4A46-9697-7D1936DE45FC');

        // Limpiamos el número (solo dejamos dígitos numéricos)
        $numeroLimpio = preg_replace('/[^0-9]/', '', $numero);

        try {
            // Hacemos la petición HTTP POST hacia el servidor de WhatsApp
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$baseUrl}/message/sendText/{$instancia}", [
                'number' => $numeroLimpio,
                'text'   => $mensaje,
            ]);

            if ($response->successful()) {
                Log::info("WhatsApp enviado con éxito a {$numeroLimpio}");
                return true;
            }

            Log::error("Error al enviar WhatsApp a {$numeroLimpio}: " . $response->body());
            return false;

        } catch (\Exception $e) {
            Log::error("Excepción al conectar con WhatsApp API: " . $e->getMessage());
            return false;
        }
    }
}