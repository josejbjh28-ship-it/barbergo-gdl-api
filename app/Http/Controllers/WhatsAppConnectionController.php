<?php

namespace App\Http\Controllers;

use App\Models\Barberia;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

class WhatsAppConnectionController extends Controller
{
    /**
     * Obtiene o genera el código QR para la Barbería (Superadmin)
     */
    public function qrBarberia(): JsonResponse
    {
        $user = Auth::user();
        if ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software') {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        $barberia = Barberia::findOrFail($user->barberia_id);
        $instancia = $barberia->whatsapp_instancia ?: 'barberia_' . $barberia->id . '_' . strtolower($barberia->codigo_invitacion);

        if (!$barberia->whatsapp_instancia) {
            $barberia->whatsapp_instancia = $instancia;
            $barberia->save();
        }

        $estado = WhatsAppService::consultarEstadoInstancia($instancia);
        $barberia->whatsapp_estado = $estado;
        $barberia->save();

        if ($estado === 'conectado') {
            return response()->json([
                'success' => true,
                'status' => 'conectado',
                'instancia' => $instancia,
                'message' => 'WhatsApp de la Barbería ya está conectado y activo.',
            ]);
        }

        $qrData = WhatsAppService::obtenerOrearInstanciaYQr($instancia);

        return response()->json([
            'success' => $qrData['success'],
            'is_unauthorized' => $qrData['is_unauthorized'] ?? false,
            'status' => $estado,
            'instancia' => $instancia,
            'qrcode' => $qrData['qrcode'] ?? null,
            'pairingCode' => $qrData['pairingCode'] ?? null,
            'message' => $qrData['message'] ?? null,
        ]);
    }

    /**
     * Obtiene o genera el código QR para el Barbero (Personal)
     */
    public function qrBarbero(): JsonResponse
    {
        $user = Auth::user();
        if (!in_array($user->rol, ['admin', 'superadmin'])) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        $instancia = $user->whatsapp_instancia ?: 'barbero_' . $user->id . '_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $user->name));

        if (!$user->whatsapp_instancia) {
            $user->whatsapp_instancia = $instancia;
            $user->save();
        }

        $estado = WhatsAppService::consultarEstadoInstancia($instancia);
        $user->whatsapp_estado = $estado;
        $user->save();

        if ($estado === 'conectado') {
            return response()->json([
                'success' => true,
                'status' => 'conectado',
                'instancia' => $instancia,
                'message' => 'Tu WhatsApp personal ya está conectado y activo.',
            ]);
        }

        $qrData = WhatsAppService::obtenerOrearInstanciaYQr($instancia);

        return response()->json([
            'success' => $qrData['success'],
            'is_unauthorized' => $qrData['is_unauthorized'] ?? false,
            'status' => $estado,
            'instancia' => $instancia,
            'qrcode' => $qrData['qrcode'] ?? null,
            'pairingCode' => $qrData['pairingCode'] ?? null,
            'message' => $qrData['message'] ?? null,
        ]);
    }

    /**
     * Consulta el estado en tiempo real (polling ajax)
     */
    public function estado(string $tipo): JsonResponse
    {
        $user = Auth::user();

        if ($tipo === 'barberia') {
            $barberia = Barberia::findOrFail($user->barberia_id);
            $instancia = $barberia->whatsapp_instancia;
            $estado = $instancia ? WhatsAppService::consultarEstadoInstancia($instancia) : 'desconectado';
            $barberia->whatsapp_estado = $estado;
            $barberia->save();

            return response()->json(['status' => $estado]);
        }

        if ($tipo === 'barbero') {
            $instancia = $user->whatsapp_instancia;
            $estado = $instancia ? WhatsAppService::consultarEstadoInstancia($instancia) : 'desconectado';
            $user->whatsapp_estado = $estado;
            $user->save();

            return response()->json(['status' => $estado]);
        }

        return response()->json(['status' => 'desconectado']);
    }

    /**
     * Desconecta la sesión de WhatsApp
     */
    public function desconectar(string $tipo): JsonResponse
    {
        $user = Auth::user();

        if ($tipo === 'barberia') {
            $barberia = Barberia::findOrFail($user->barberia_id);
            if ($barberia->whatsapp_instancia) {
                WhatsAppService::desconectarInstancia($barberia->whatsapp_instancia);
                $barberia->whatsapp_estado = 'desconectado';
                $barberia->save();
            }
            return response()->json(['success' => true, 'message' => 'WhatsApp de la barbería desconectado']);
        }

        if ($tipo === 'barbero') {
            if ($user->whatsapp_instancia) {
                WhatsAppService::desconectarInstancia($user->whatsapp_instancia);
                $user->whatsapp_estado = 'desconectado';
                $user->save();
            }
            return response()->json(['success' => true, 'message' => 'Tu WhatsApp personal fue desconectado']);
        }

        return response()->json(['success' => false], 400);
    }

    /**
     * Prueba la conexión con el servidor Evolution API
     */
    public function probarConexion(): JsonResponse
    {
        $res = WhatsAppService::probarConexion();
        return response()->json($res);
    }

    /**
     * Guarda la configuración de WhatsApp (.env) desde el panel de Superadmin
     */
    public function guardarConfiguracion(Request $request): JsonResponse
    {
        $user = Auth::user();
        if ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software') {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        $url = rtrim(trim($request->input('url', '')), '/');
        $apiKey = trim($request->input('apiKey', ''));

        if (empty($url) || empty($apiKey)) {
            return response()->json(['success' => false, 'message' => 'URL y API Key son obligatorios'], 422);
        }

        // Probar si las credenciales son válidas antes de guardar
        $test = WhatsAppService::probarConexion($url, $apiKey);
        if (!$test['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error al validar con Evolution API: ' . ($test['message'] ?? 'Verifica tu API Key en Railway'),
            ], 400);
        }

        $this->actualizarEnv([
            'WHATSAPP_API_URL' => $url,
            'WHATSAPP_API_KEY' => $apiKey,
        ]);

        return response()->json([
            'success' => true,
            'message' => '¡Configuración de WhatsApp guardada y verificada exitosamente!',
        ]);
    }

    private function actualizarEnv(array $datos): void
    {
        $envPath = base_path('.env');
        if (!file_exists($envPath)) return;

        $envContent = file_get_contents($envPath);
        foreach ($datos as $key => $value) {
            if (preg_match("/^{$key}=/m", $envContent)) {
                $envContent = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $envContent);
            } else {
                $envContent .= "\n{$key}={$value}";
            }
        }
        file_put_contents($envPath, $envContent);
    }
}
