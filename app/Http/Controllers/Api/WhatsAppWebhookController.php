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

        $evento = strtolower((string) $request->input('event', ''));
        if ($evento !== '' && !in_array($evento, ['messages.upsert', 'messages_upsert'], true)) {
            return response()->json(['status' => 'ignored', 'reason' => 'non_upsert_event']);
        }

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

        if (
            empty($remoteJid)
            || str_contains($remoteJid, '@g.us')
            || str_contains($remoteJid, 'broadcast')
            || str_contains($remoteJid, '@newsletter')
        ) {
            return response()->json(['status' => 'ignored', 'reason' => 'group_or_broadcast']);
        }

        $rawTimestamp = $request->input('data.messageTimestamp');
        if (is_numeric($rawTimestamp)) {
            $ts = (int) $rawTimestamp;
            if ($ts > 9999999999) {
                $ts = (int) floor($ts / 1000);
            }
            if ($ts > 0 && (time() - $ts) > 120) {
                return response()->json(['status' => 'ignored', 'reason' => 'stale_message']);
            }
        }

        $mensajeTexto = trim((string) (
            $request->input('data.message.conversation')
            ?? $request->input('data.message.extendedTextMessage.text')
            ?? $request->input('message')
            ?? ''
        ));

        if ($mensajeTexto === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'empty_text']);
        }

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

        $messageId = (string) $request->input('data.key.id', '');
        if ($messageId !== '') {
            $msgKey = 'wa_msg_' . md5($instancia . '|' . $messageId);
            if (!Cache::add($msgKey, true, now()->addHours(24))) {
                return response()->json(['status' => 'ignored', 'reason' => 'duplicate_message_id']);
            }
        }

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

        $claveContacto = $ultimos10 !== '' ? $ultimos10 : $destinatario;
        $cooldownKey = 'wa_cooldown_' . md5($instancia . '|' . $claveContacto);
        if (!Cache::add($cooldownKey, true, now()->addHours(24))) {
            return response()->json(['status' => 'ignored', 'reason' => 'contact_cooldown_24h']);
        }

        $rateKey = 'wa_rate_' . md5($instancia . '|' . now()->format('YmdHi'));
        $conteoMinuto = (int) Cache::get($rateKey, 0);
        if ($conteoMinuto >= 10) {
            Log::warning("Webhook WhatsApp pausado por rate limit en instancia {$instancia}");
            return response()->json(['status' => 'ignored', 'reason' => 'instance_rate_limit']);
        }
        Cache::put($rateKey, $conteoMinuto + 1, now()->addMinutes(2));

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
