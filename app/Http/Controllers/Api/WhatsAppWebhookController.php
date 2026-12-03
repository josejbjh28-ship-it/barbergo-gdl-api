<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barberia;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // 1. Validar estrictamente que sea un evento de mensaje entrante (messages.upsert)
        $evento = strtolower((string) $request->input('event', ''));
        if ($evento !== '' && !in_array($evento, ['messages.upsert', 'messages_upsert'], true)) {
            return response()->json(['status' => 'ignored', 'reason' => 'non_upsert_event']);
        }

        // 2. Ignorar mensajes enviados por nosotros mismos (fromMe) para evitar bucles
        $fromMe = filter_var($request->input('data.key.fromMe', false), FILTER_VALIDATE_BOOLEAN);
        if ($fromMe) {
            return response()->json(['status' => 'ignored', 'reason' => 'fromMe']);
        }

        $remoteJid = (string) (
            $request->input('data.key.remoteJid')
            ?: $request->input('sender')
            ?: $request->input('phone')
            ?: ''
        );

        // Ignorar grupos, estados, difusiones y canales
        if (
            empty($remoteJid)
            || str_contains($remoteJid, '@g.us')
            || str_contains($remoteJid, 'broadcast')
            || str_contains($remoteJid, '@newsletter')
        ) {
            return response()->json(['status' => 'ignored', 'reason' => 'group_or_broadcast']);
        }

        // 3. Ignorar mensajes antiguos (> 2 minutos) para evitar envíos masivos al reconectar/reiniciar Evolution API
        $rawTimestamp = $request->input('data.messageTimestamp');
        if (is_numeric($rawTimestamp)) {
            $ts = (int) $rawTimestamp;
            if ($ts > 9999999999) {
                $ts = (int) floor($ts / 1000); // convertir milisegundos a segundos
            }
            if ($ts > 0 && (time() - $ts) > 120) {
                return response()->json(['status' => 'ignored', 'reason' => 'stale_message']);
            }
        }

        // 4. Extraer solo texto real enviado por el usuario
        $mensajeTexto = trim((string) (
            $request->input('data.message.conversation')
            ?? $request->input('data.message.extendedTextMessage.text')
            ?? $request->input('message')
            ?? ''
        ));

        if ($mensajeTexto === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'empty_text']);
        }

        // 5. Anti-bucle #1: Nunca responder a mensajes generados por nuestro propio bot o notificaciones del sistema
        $textoLower = mb_strtolower($mensajeTexto, 'UTF-8');
        $firmasBot = [
            'reservar tu cita',
            'recordatorio de tu cita',
            'nueva cita agendada',
            'cita confirmada en',
            'cita cancelada',
            'barbergo gdl',
            'barbergo-gdl',
            '/login',
        ];
        foreach ($firmasBot as $firma) {
            if (str_contains($textoLower, $firma)) {
                return response()->json(['status' => 'ignored', 'reason' => 'bot_signature']);
            }
        }

        $instancia = (string) ($request->input('instance') ?? 'default');

        // 6. Deduplicación estricta por ID de mensaje (evita duplicados si Evolution API reintenta o se traba)
        $messageId = (string) $request->input('data.key.id', '');
        if ($messageId !== '') {
            $msgKey = 'wa_msg_' . md5($instancia . '|' . $messageId);
            if (!Cache::add($msgKey, true, now()->addHours(24))) {
                return response()->json(['status' => 'ignored', 'reason' => 'duplicate_message_id']);
            }
        }

        // Resolver destinatario (preferir teléfono real sobre @lid)
        $remoteJidAlt = (string) (
            $request->input('data.key.remoteJidAlt')
            ?: $request->input('data.key.participantAlt')
            ?: ''
        );

        $destinatario = (!empty($remoteJidAlt) && !str_contains($remoteJidAlt, '@lid'))
            ? $remoteJidAlt
            : $remoteJid;

        if (!str_contains($destinatario, '@lid')) {
            $destinatario = preg_replace('/[^0-9]/', '', explode('@', $destinatario)[0]);
        }

        $telefonoLimpio = preg_replace('/[^0-9]/', '', explode('@', $destinatario)[0]);
        $ultimos10 = strlen($telefonoLimpio) >= 10 ? substr($telefonoLimpio, -10) : $telefonoLimpio;

        // 7. Anti-bucle #2: Ignorar mensajes provenientes de números propios de barberías o barberos registrados
        // Evita ping-pong infinito cuando se tienen conectados dos celulares (barbería y barbero, o dos barberos)
        if (strlen($ultimos10) === 10) {
            $esNumeroBarberia = Barberia::where('telefono', 'like', '%' . $ultimos10)->exists();
            $esNumeroBarbero = User::whereIn('rol', ['superadmin', 'admin'])
                ->where('telefono', 'like', '%' . $ultimos10)
                ->exists();

            if ($esNumeroBarberia || $esNumeroBarbero) {
                Log::info("Webhook WhatsApp ignorado: remitente interno ({$ultimos10}) en instancia {$instancia}");
                return response()->json(['status' => 'ignored', 'reason' => 'internal_staff_number']);
            }
        }

        // 8. Cooldown de 24 horas por contacto e instancia (máximo 1 respuesta automática al día por chat)
        $claveContacto = $ultimos10 !== '' ? $ultimos10 : $destinatario;
        $cooldownKey = 'wa_cooldown_' . md5($instancia . '|' . $claveContacto);
        if (!Cache::add($cooldownKey, true, now()->addHours(24))) {
            return response()->json(['status' => 'ignored', 'reason' => 'contact_cooldown_24h']);
        }

        // 9. Cortocircuito global de seguridad por instancia (máx. 10 auto-respuestas por minuto)
        $rateKey = 'wa_rate_' . md5($instancia . '|' . now()->format('YmdHi'));
        $conteoMinuto = (int) Cache::get($rateKey, 0);
        if ($conteoMinuto >= 10) {
            Log::warning("Webhook WhatsApp pausado por rate limit en instancia {$instancia}");
            return response()->json(['status' => 'ignored', 'reason' => 'instance_rate_limit']);
        }
        Cache::put($rateKey, $conteoMinuto + 1, now()->addMinutes(2));

        // 10. Identificar la Barbería y Barbero por la instancia
        $pushName = (string) ($request->input('data.pushName') ?: 'Cliente');
        $barberia = null;
        $barbero = null;

        if (str_starts_with($instancia, 'barberia_')) {
            $barberia = Barberia::where('whatsapp_instancia', $instancia)->first();
        } elseif (str_starts_with($instancia, 'barbero_')) {
            $barbero = User::where('whatsapp_instancia', $instancia)->first();
            if ($barbero) {
                $barberia = Barberia::find($barbero->barberia_id);
            }
        }

        if (!$barberia) {
            $barberia = Barberia::where('whatsapp_instancia', $instancia)
                ->orWhere('codigo_invitacion', $instancia)
                ->first() ?? Barberia::first();
        }

        $nombreBarberia = $barberia ? $barberia->nombre : 'BarberGo GDL';
        $urlAgendar = url('/login');

        // 11. Flujo del Chatbot según la instancia (Barbero personal o Barbería general)
        if ($barbero) {
            $respuesta = "¡Hola, {$pushName}! 💈✂️\n\n"
                       . "Te comunicas al WhatsApp de *{$barbero->name}* en *{$nombreBarberia}*.\n\n"
                       . "Para ver mis servicios disponibles, horarios libres y *reservar tu cita en vivo*, entra directamente aquí:\n\n"
                       . "👉 {$urlAgendar}\n\n"
                       . "Al confirmar en la plataforma, te llegará tu confirmación al instante y un recordatorio automático 30 min antes. ¡Nos vemos en la barbería!";
        } else {
            $respuesta = "¡Hola, {$pushName}! 💈✂️\n\n"
                       . "Bienvenido a *{$nombreBarberia}* (Guadalajara).\n\n"
                       . "Para ver a nuestros barberos, catálogo de servicios, precios y *reservar tu cita en tiempo real*, entra a nuestra plataforma oficial aquí:\n\n"
                       . "👉 {$urlAgendar}\n\n"
                       . "Una vez que agendes en la web, recibirás tu confirmación de inmediato y un recordatorio automático 30 minutos antes de tu cita. ¡Te esperamos!";
        }

        WhatsAppService::enviarTexto($destinatario, $respuesta, $instancia);

        return response()->json([
            'status' => 'success',
            'message' => 'Mensaje de bienvenida y enlace web enviado con éxito',
        ]);
    }
}
