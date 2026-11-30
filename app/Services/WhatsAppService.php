<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public static function getBaseUrl(): string
    {
        return rtrim(trim((string) env('WHATSAPP_API_URL', '')), '/');
    }

    public static function getApiKey(): string
    {
        return trim((string) env('WHATSAPP_API_KEY', ''));
    }

    /**
     * Cliente HTTP configurado con IPv4 forzado para evitar timeouts de DNS IPv6 en Windows/cURL
     */
    private static function httpClient(string $apiKey, int $timeout = 15, bool $json = false)
    {
        $headers = ['apikey' => $apiKey];
        if ($json) {
            $headers['Content-Type'] = 'application/json';
        }

        return Http::withHeaders($headers)
            ->withOptions([
                'force_ip_resolve' => 'v4',
            ])
            ->timeout($timeout);
    }

    /**
     * Prueba la conexión general contra el servidor de Evolution API
     */
    public static function probarConexion(?string $baseUrl = null, ?string $apiKey = null): array
    {
        $baseUrl = $baseUrl ? rtrim(trim($baseUrl), '/') : self::getBaseUrl();
        $apiKey  = $apiKey ? trim($apiKey) : self::getApiKey();

        try {
            $response = self::httpClient($apiKey, 10)
                ->get("{$baseUrl}/instance/fetchInstances");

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
            $response = self::httpClient($apiKey, 15, true)
                ->post("{$baseUrl}/message/sendText/{$instancia}", [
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
     * Envía una notificación al chat privado del barbero.
     * Intenta primero con la instancia de la barbería y, si falla o no existe, usa la instancia personal del barbero.
     */
    public static function enviarABarbero(\App\Models\User $barbero, string $mensaje, ?string $instanciaBarberia = null): bool
    {
        if (empty($barbero->telefono)) {
            return false;
        }

        $instancias = array_values(array_unique(array_filter([
            $instanciaBarberia,
            $barbero->whatsapp_instancia ?? null,
        ])));

        if (empty($instancias)) {
            $instancias = ['default'];
        }

        foreach ($instancias as $instancia) {
            if (self::enviarTexto($barbero->telefono, $mensaje, $instancia)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Envía una notificación al cliente intentando primero desde la instancia de la barbería
     * y, si no está conectada, usando como respaldo la instancia personal del barbero.
     */
    public static function enviarACliente(string $telefono, string $mensaje, ?string $instanciaBarberia = null, ?string $instanciaBarbero = null): bool
    {
        if (empty($telefono)) {
            return false;
        }

        $instancias = array_values(array_unique(array_filter([
            $instanciaBarberia,
            $instanciaBarbero,
        ])));

        if (empty($instancias)) {
            $instancias = ['default'];
        }

        foreach ($instancias as $instancia) {
            if (self::enviarTexto($telefono, $mensaje, $instancia)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Notifica al chat privado del barbero cuando una cita es cancelada.
     */
    public static function notificarCancelacionBarbero(\App\Models\Cita $cita, ?string $canceladoPor = null): bool
    {
        $cita->loadMissing(['barbero.barberia', 'cliente', 'servicio']);
        $barbero = $cita->barbero;

        if (!$barbero || empty($barbero->telefono)) {
            return false;
        }

        $clienteNombre  = $cita->cliente ? $cita->cliente->name : 'Cliente';
        $clienteTel     = ($cita->cliente && $cita->cliente->telefono) ? $cita->cliente->telefono : 'Web';
        $servicioNombre = $cita->servicio ? $cita->servicio->nombre : 'Servicio';
        $barberia       = $barbero->barberia ?? \App\Models\Barberia::find($cita->barberia_id);
        $instanciaBarb  = $barberia ? $barberia->whatsapp_instancia : null;

        $mensaje = "❌ *CITA CANCELADA* 💈\n\n"
                 . "👤 *Cliente:* {$clienteNombre} ({$clienteTel})\n"
                 . "✂️ *Servicio:* {$servicioNombre}\n"
                 . "📅 *Fecha:* {$cita->fecha}\n"
                 . "⏰ *Horario:* " . substr($cita->hora_inicio, 0, 5) . " a " . substr($cita->hora_fin, 0, 5) . " hrs\n"
                 . ($canceladoPor ? "ℹ️ *Cancelada por:* {$canceladoPor}\n" : '')
                 . "\nTu horario ha quedado nuevamente libre en la agenda.";

        return self::enviarABarbero($barbero, $mensaje, $instanciaBarb);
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
            $res = self::httpClient($apiKey, 10, true)
                ->post("{$baseUrl}/webhook/set/{$nombreInstancia}", [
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
            $connectRes = self::httpClient($apiKey, 15)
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
            $createRes = self::httpClient($apiKey, 15, true)
                ->post("{$baseUrl}/instance/create", [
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
            $response = self::httpClient($apiKey, 10)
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
            $response = self::httpClient($apiKey, 10)
                ->delete("{$baseUrl}/instance/logout/{$nombreInstancia}");

            return $response->successful();
        } catch (\Exception $e) {
            Log::error("Error desconectando instancia {$nombreInstancia}: " . $e->getMessage());
            return false;
        }
    }
}
