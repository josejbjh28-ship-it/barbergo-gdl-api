<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected static function getBaseUrl(): string
    {
        return rtrim(trim(env('WHATSAPP_API_URL', 'https://evolution-api-production-88374dab.up.railway.app')), '/');
    }

    protected static function getApiKey(): string
    {
        return env('WHATSAPP_API_KEY', 'CCD9DD90EC9E-4A46-9697-7D1936DE45FC');
    }

    /**
     * Envía un mensaje de texto a un número de WhatsApp usando una instancia específica
     */
    public static function enviarTexto(string $numero, string $mensaje, string $instancia = 'default'): bool
    {
        $baseUrl = self::getBaseUrl();
        $apiKey  = self::getApiKey();

        $numeroLimpio = preg_replace('/[^0-9]/', '', $numero);

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$baseUrl}/message/sendText/{$instancia}", [
                'number' => $numeroLimpio,
                'text'   => $mensaje,
            ]);

            if ($response->successful()) {
                Log::info("WhatsApp enviado con éxito a {$numeroLimpio} desde instancia {$instancia}");
                return true;
            }

            Log::error("Error al enviar WhatsApp a {$numeroLimpio} desde {$instancia}: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("Excepción al conectar con WhatsApp API: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Crea o conecta una instancia en Evolution API y obtiene el código QR en base64
     */
    public static function obtenerOrearInstanciaYQr(string $nombreInstancia): array
    {
        $baseUrl = self::getBaseUrl();
        $apiKey  = self::getApiKey();

        try {
            // 1. Intentar conectar la instancia existente
            $connectRes = Http::withHeaders(['apikey' => $apiKey])
                ->get("{$baseUrl}/instance/connect/{$nombreInstancia}");

            if ($connectRes->successful()) {
                $data = $connectRes->json();
                $base64 = $data['base64'] ?? $data['qrcode']['base64'] ?? null;
                $pairingCode = $data['pairingCode'] ?? null;

                if ($base64) {
                    return [
                        'success' => true,
                        'status' => 'connecting',
                        'qrcode' => $base64,
                        'pairingCode' => $pairingCode,
                    ];
                }
            }

            // 2. Si no existe, crear la instancia
            $createRes = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$baseUrl}/instance/create", [
                'instanceName' => $nombreInstancia,
                'token' => md5($nombreInstancia . time()),
                'qrcode' => true,
                'integration' => 'WHATSAPP-BAILEYS',
            ]);

            if ($createRes->successful()) {
                $createData = $createRes->json();
                $base64 = $createData['qrcode']['base64'] ?? $createData['base64'] ?? null;

                return [
                    'success' => true,
                    'status' => 'created',
                    'qrcode' => $base64,
                ];
            }

            return [
                'success' => false,
                'message' => 'No se pudo generar el código QR: ' . $createRes->body(),
            ];
        } catch (\Exception $e) {
            Log::error("Error al gestionar instancia {$nombreInstancia}: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Consulta el estado de conexión de la instancia (open, close, connecting)
     */
    public static function consultarEstadoInstancia(string $nombreInstancia): string
    {
        $baseUrl = self::getBaseUrl();
        $apiKey  = self::getApiKey();

        try {
            $response = Http::withHeaders(['apikey' => $apiKey])
                ->get("{$baseUrl}/instance/connectionState/{$nombreInstancia}");

            if ($response->successful()) {
                $data = $response->json();
                $state = $data['instance']['state'] ?? 'close';
                return $state === 'open' ? 'conectado' : ($state === 'connecting' ? 'conectando' : 'desconectado');
            }
        } catch (\Exception $e) {
            Log::error("Error consultando estado de {$nombreInstancia}: " . $e->getMessage());
        }

        return 'desconectado';
    }

    /**
     * Cierra la sesión de WhatsApp de una instancia
     */
    public static function desconectarInstancia(string $nombreInstancia): bool
    {
        $baseUrl = self::getBaseUrl();
        $apiKey  = self::getApiKey();

        try {
            $response = Http::withHeaders(['apikey' => $apiKey])
                ->delete("{$baseUrl}/instance/logout/{$nombreInstancia}");

            return $response->successful();
        } catch (\Exception $e) {
            Log::error("Error desconectando instancia {$nombreInstancia}: " . $e->getMessage());
            return false;
        }
    }
}
