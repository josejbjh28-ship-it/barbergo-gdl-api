<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public static function getBaseUrl(): string
    {
        return rtrim(trim(env('WHATSAPP_API_URL', 'https://evolution-api-production-88374dab.up.railway.app')), '/');
    }

    public static function getApiKey(): string
    {
        return env('WHATSAPP_API_KEY', '85bf92ea88ea396df06fdcd49b0063eed9b95058bfb65c60c54901a23497f86e');
    }

    /**
     * Prueba la conexión general contra el servidor de Evolution API
     */
    public static function probarConexion(?string $baseUrl = null, ?string $apiKey = null): array
    {
        $baseUrl = $baseUrl ? rtrim(trim($baseUrl), '/') : self::getBaseUrl();
        $apiKey  = $apiKey ? trim($apiKey) : self::getApiKey();

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
            ])->timeout(6)->get("{$baseUrl}/instance/fetchInstances");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Conexión exitosa con Evolution API',
                    'instances' => $response->json(),
                ];
            }

            if ($response->status() === 401) {
                return [
                    'success' => false,
                    'status' => 401,
                    'message' => '401 Unauthorized: La API Key configurada no es válida. Revisa la variable AUTHENTICATION_API_KEY en tu servicio de Railway.',
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => 'Respuesta de Evolution API: ' . $response->body(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'No se pudo conectar al servidor: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Envía un mensaje de texto a un número de WhatsApp usando una instancia específica
     */
    public static function enviarTexto(string $numero, string $mensaje, string $instancia = 'default'): bool
    {
        $baseUrl = self::getBaseUrl();
        $apiKey  = self::getApiKey();

        $targetNumber = str_contains($numero, '@') ? $numero : preg_replace('/[^0-9]/', '', $numero);

        // Si es un número móvil de 10 dígitos (México), anteponemos código de país 52
        if (!str_contains($targetNumber, '@') && strlen($targetNumber) === 10) {
            $targetNumber = '52' . $targetNumber;
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(8)->post("{$baseUrl}/message/sendText/{$instancia}", [
                'number' => $targetNumber,
                'text'   => $mensaje,
            ]);

            if ($response->successful()) {
                Log::info("WhatsApp enviado con éxito a {$targetNumber} desde instancia {$instancia}");
                return true;
            }

            Log::error("Error al enviar WhatsApp a {$targetNumber} desde {$instancia}: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("Excepción al conectar con WhatsApp API: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Configura el webhook de una instancia en Evolution API
     */
    public static function configurarWebhook(string $nombreInstancia, ?string $webhookUrl = null): bool
    {
        $baseUrl = self::getBaseUrl();
        $apiKey  = self::getApiKey();
        $url = $webhookUrl ?: (env('WHATSAPP_WEBHOOK_URL') ?: url('/api/v1/webhook/whatsapp'));

        try {
            $res = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(6)->post("{$baseUrl}/webhook/set/{$nombreInstancia}", [
                'webhook' => [
                    'enabled' => true,
                    'url' => $url,
                    'byEvents' => false,
                    'base64' => false,
                    'events' => [
                        'MESSAGES_UPSERT'
                    ]
                ]
            ]);

            return $res->successful();
        } catch (\Exception $e) {
            Log::warning("No se pudo configurar webhook para {$nombreInstancia}: " . $e->getMessage());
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
                ->timeout(8)
                ->get("{$baseUrl}/instance/connect/{$nombreInstancia}");

            if ($connectRes->successful()) {
                $data = $connectRes->json();
                $base64 = $data['base64'] ?? $data['qrcode']['base64'] ?? null;
                $pairingCode = $data['pairingCode'] ?? null;

                if ($base64) {
                    self::configurarWebhook($nombreInstancia);
                    return [
                        'success' => true,
                        'status' => 'connecting',
                        'qrcode' => $base64,
                        'pairingCode' => $pairingCode,
                    ];
                }
            }

            if ($connectRes->status() === 401) {
                return [
                    'success' => false,
                    'is_unauthorized' => true,
                    'message' => 'Error 401 Unauthorized: La API Key configurada no coincide con tu servicio en Railway. Revisa AUTHENTICATION_API_KEY en Railway.',
                ];
            }

            // 2. Si no existe, crear la instancia
            $createRes = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(8)->post("{$baseUrl}/instance/create", [
                'instanceName' => $nombreInstancia,
                'token' => md5($nombreInstancia . time()),
                'qrcode' => true,
                'integration' => 'WHATSAPP-BAILEYS',
            ]);

            if ($createRes->successful()) {
                $createData = $createRes->json();
                $base64 = $createData['qrcode']['base64'] ?? $createData['base64'] ?? null;
                self::configurarWebhook($nombreInstancia);

                return [
                    'success' => true,
                    'status' => 'created',
                    'qrcode' => $base64,
                ];
            }

            if ($createRes->status() === 401) {
                return [
                    'success' => false,
                    'is_unauthorized' => true,
                    'message' => 'Error 401 Unauthorized: La API Key configurada no coincide con tu servicio en Railway. Revisa AUTHENTICATION_API_KEY en Railway.',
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
                ->timeout(6)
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
                ->timeout(6)
                ->delete("{$baseUrl}/instance/logout/{$nombreInstancia}");

            return $response->successful();
        } catch (\Exception $e) {
            Log::error("Error desconectando instancia {$nombreInstancia}: " . $e->getMessage());
            return false;
        }
    }
}
