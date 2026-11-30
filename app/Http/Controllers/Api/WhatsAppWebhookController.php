<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barberia;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // 1. Recibimos la información enviada por Evolution API
        $payload = $request->all();
        Log::info("Webhook WhatsApp recibido:", $payload);

        // Validamos si es un mensaje enviado por nosotros mismos (fromMe) para evitar bucles infinitos
        $fromMe = $request->input('data.key.fromMe') ?? false;
        if ($fromMe) {
            return response()->json(['status' => 'ignored', 'reason' => 'fromMe']);
        }

        $remoteJid = $request->input('data.key.remoteJid') 
                  ?: $request->input('sender') 
                  ?: $request->input('phone') 
                  ?: '';

        $remoteJidAlt = $request->input('data.key.remoteJidAlt')
                     ?: $request->input('data.key.participantAlt')
                     ?: '';

        // Si viene LID y tenemos la alternativa telefónica, usamos la alternativa
        $destinatario = (!empty($remoteJidAlt) && !str_contains($remoteJidAlt, '@lid')) 
                      ? $remoteJidAlt 
                      : $remoteJid;

        // Limpiamos número de teléfono si no es LID
        if (!str_contains($destinatario, '@lid')) {
            $destinatario = preg_replace('/[^0-9]/', '', explode('@', $destinatario)[0]);
        }

        // Ignoramos mensajes de grupos (@g.us o status@broadcast)
        if (str_contains($remoteJid, '@g.us') || str_contains($remoteJid, 'broadcast')) {
            return response()->json(['status' => 'ignored', 'reason' => 'group_or_broadcast']);
        }

        // Extraemos solo el mensaje de texto enviado por el usuario
        $mensajeTexto = trim(
            $request->input('data.message.conversation') 
            ?? $request->input('data.message.extendedTextMessage.text') 
            ?? $request->input('message') 
            ?? ''
        );

        // Nombre con el que el cliente se tiene guardado en WhatsApp
        $pushName = $request->input('data.pushName') ?? 'Cliente';

        // Si no hay teléfono o mensaje, respondemos OK para no bloquear el webhook
        if (empty($remoteJid) || empty($mensajeTexto)) {
            return response()->json(['status' => 'ignored', 'reason' => 'empty_data']);
        }

        // Limpiamos el teléfono (quitamos @s.whatsapp.net y símbolos)
        $telefonoLimpio = preg_replace('/[^0-9]/', '', explode('@', $remoteJid)[0]);

        // 2. Identificar la Barbería y Barbero por la instancia
        $instancia = $request->input('instance') ?? 'default';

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
        $urlAgendar = url('/cliente/agendar');

        // 3. Flujo del Chatbot según la instancia (Barbero personal o Barbería general)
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
