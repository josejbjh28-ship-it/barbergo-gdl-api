<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barberia;
use App\Models\Cita;
use App\Models\HorarioDisponible;
use App\Models\Servicio;
use App\Models\User;
use App\Models\WhatsappSesion;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // 1. Recibimos la información que nos manda el servidor de WhatsApp (Evolution API / Gateway)
        $payload = $request->all();
        Log::info("Webhook WhatsApp recibido:", $payload);

        // Obtenemos los datos básicos del mensaje
        $telefono = $request->input('data.key.remoteJid') 
                    ?? $request->input('sender') 
                    ?? $request->input('phone');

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
        if (!$telefono || empty($mensajeTexto)) {
            return response()->json(['status' => 'ignored']);
        }

        // Limpiamos el teléfono (quitamos @s.whatsapp.net y símbolos)
        $telefonoLimpio = preg_replace('/[^0-9]/', '', explode('@', $telefono)[0]);

        // 2. Identificar la Barbería (Multi-Inquilino por instancia o código)
        $instancia = $request->input('instance') ?? 'default';
        $barberia = Barberia::where('whatsapp_instancia', $instancia)
            ->orWhere('codigo_invitacion', $instancia)
            ->first() ?? Barberia::first();

        if (!$barberia) {
            return response()->json(['error' => 'Barbería no encontrada'], 404);
        }

        // 3. Flujo Simplificado del Chatbot: Bienvenida + Enlace a la Plataforma Web
        $urlAgendar = url('/cliente/agendar');
        $respuesta = "¡Hola, {$pushName}! 💈\n\n"
                   . "Bienvenido a *{$barberia->nombre}*.\n\n"
                   . "Para ver a nuestros barberos, catálogo de servicios, precios y *reservar tu cita en tiempo real* según tus horarios preferidos, entra a nuestra plataforma web oficial aquí:\n\n"
                   . "👉 {$urlAgendar}\n\n"
                   . "Una vez que agendes en la web, recibirás tu confirmación de inmediato y un recordatorio 30 minutos antes. ¡Te esperamos!";

        WhatsAppService::enviarTexto($telefonoLimpio, $respuesta, $instancia);

        return response()->json([
            'status' => 'success',
            'message' => 'Mensaje de bienvenida y enlace web enviado con éxito',
        ]);
                'rol'         => 'cliente',
                'barberia_id' => $barberia->id,
            ]
        );

        // Si el cliente escribe "menu", "hola" o "cancelar", reiniciamos el flujo
        if (in_array(strtolower($mensajeTexto), ['hola', 'menu', 'menú', 'cancelar', 'inicio'])) {
            $sesion->paso = 'inicio';
            $sesion->datos_temporales = null;
            $sesion->save();
        }

        // 5. Procesar el paso según el estado de la conversación
        $this->procesarConversacion($sesion, $mensajeTexto, $barberia, $cliente, $instancia);

        return response()->json(['status' => 'success']);
    }

    private function procesarConversacion(WhatsappSesion $sesion, string $mensaje, Barberia $barberia, User $cliente, string $instancia)
    {
        switch ($sesion->paso) {

            // ==========================================
            // PASO 1: MENÚ PRINCIPAL
            // ==========================================
            case 'inicio':
                $respuesta = "👋 ¡Hola, *{$cliente->name}*! Bienvenido a *{$barberia->nombre}* 💈\n\n"
                           . "¿Cómo deseas agendar o atenderte hoy?\n\n"
                           . "1️⃣ *Agendar por nuestro Sitio Web* (Ver fotos, catálogo y reservar fácil)\n"
                           . "2️⃣ *Agendar aquí mismo por WhatsApp* (Te asisto paso a paso)\n"
                           . "3️⃣ *Ver Servicios y Precios*\n"
                           . "4️⃣ *Ver mis citas agendadas*\n\n"
                           . "_Escribe el número de tu opción (1, 2, 3 o 4):_";

                $sesion->paso = 'esperando_menu';
                $sesion->save();

                WhatsAppService::enviarTexto($sesion->telefono, $respuesta, $instancia);
                break;

            // ==========================================
            // PASO 2: EVALUAR OPCIÓN DEL MENÚ
            // ==========================================
            case 'esperando_menu':
                if ($mensaje === '1') {
                    // Opción 1: Enlace a la Web
                    $urlWeb = url("/cliente/agendar");
                    $respuesta = "🌐 *¡Excelente opción!*\n\n"
                               . "Puedes agendar tu cita, ver la galería y elegir todo desde nuestra página web aquí:\n"
                               . "👉 {$urlWeb}\n\n"
                               . "_Si prefieres hacerlo por aquí más tarde, solo escríbeme *Hola*._";

                    $sesion->paso = 'inicio';
                    $sesion->save();
                    WhatsAppService::enviarTexto($sesion->telefono, $respuesta, $instancia);

                } elseif ($mensaje === '2') {
                    // Opción 2: Agendar por WhatsApp -> Mostramos los barberos de ESTA barbería
                    $barberos = User::where('barberia_id', $barberia->id)
                                    ->whereIn('rol', ['superadmin', 'admin'])
                                    ->get();

                    if ($barberos->isEmpty()) {
                        WhatsAppService::enviarTexto($sesion->telefono, "Lo sentimos, no hay barberos registrados en este momento.", $instancia);
                        return;
                    }

                    $respuesta = "✂️ *Elige a tu barbero:*\n\n";
                    $mapaBarberos = [];
                    $i = 1;
                    foreach ($barberos as $b) {
                        $respuesta .= "{$i}️⃣ *{$b->name}* - {$b->descripcion}\n";
                        $mapaBarberos[$i] = $b->id;
                        $i++;
                    }
                    $respuesta .= "\n_Escribe el número del barbero que deseas:_";

                    // Guardamos el mapa en datos temporales para saber a cuál eligió
                    $sesion->paso = 'eligiendo_barbero';
                    $sesion->datos_temporales = ['barberos_map' => $mapaBarberos];
                    $sesion->save();

                    WhatsAppService::enviarTexto($sesion->telefono, $respuesta, $instancia);

                } elseif ($mensaje === '3') {
                    // Opción 3: Ver servicios
                    $servicios = Servicio::where('barberia_id', $barberia->id)->get();
                    $respuesta = "💈 *Catálogo de Servicios:*\n\n";
                    foreach ($servicios as $s) {
                        $respuesta .= "• *{$s->nombre}*: $" . number_format($s->precio, 2) . " ({$s->duracion_minutos} min)\n  _{$s->descripcion}_\n\n";
                    }
                    $respuesta .= "Para agendar, escribe *2*. O escribe *Menu* para volver.";
                    WhatsAppService::enviarTexto($sesion->telefono, $respuesta, $instancia);

                } elseif ($mensaje === '4') {
                    // Opción 4: Mis citas
                    $citas = Cita::where('cliente_id', $cliente->id)
                                 ->where('fecha', '>=', now()->toDateString())
                                 ->whereIn('estado', ['pendiente', 'confirmada'])
                                 ->with(['barbero', 'servicio'])
                                 ->get();

                    if ($citas->isEmpty()) {
                        $respuesta = "No tienes citas activas próximas.\nEscribe *2* para agendar una.";
                    } else {
                        $respuesta = "📅 *Tus próximas citas:*\n\n";
                        foreach ($citas as $c) {
                            $respuesta .= "• *Fecha:* {$c->fecha} {$c->hora_inicio}\n  *Barbero:* {$c->barbero->name}\n  *Servicio:* {$c->servicio->nombre}\n  *Estado:* {$c->estado}\n\n";
                        }
                    }
                    WhatsAppService::enviarTexto($sesion->telefono, $respuesta, $instancia);

                } else {
                    WhatsAppService::enviarTexto($sesion->telefono, "⚠️ Opción no válida. Por favor escribe 1, 2, 3 o 4.", $instancia);
                }
                break;

            // ==========================================
            // PASO 3: SELECCIÓN DE BARBERO -> MOSTRAR SERVICIOS
            // ==========================================
            case 'eligiendo_barbero':
                $mapa = $sesion->datos_temporales['barberos_map'] ?? [];
                $opcion = (int) $mensaje;

                if (!isset($mapa[$opcion])) {
                    WhatsAppService::enviarTexto($sesion->telefono, "⚠️ Por favor ingresa un número de barbero válido.", $instancia);
                    return;
                }

                $barberoId = $mapa[$opcion];
                $barbero = User::find($barberoId);

                // Mostramos los servicios
                $servicios = Servicio::where('barberia_id', $barberia->id)->get();
                $mapaServicios = [];
                $respuesta = "Has elegido a *{$barbero->name}*.\n\n¿Qué servicio te vas a realizar?\n\n";
                $i = 1;
                foreach ($servicios as $s) {
                    $respuesta .= "{$i}️⃣ *{$s->nombre}* - $" . number_format($s->precio, 2) . "\n";
                    $mapaServicios[$i] = $s->id;
                    $i++;
                }
                $respuesta .= "\n_Escribe el número del servicio:_";

                $sesion->paso = 'eligiendo_servicio';
                $sesion->datos_temporales = [
                    'barbero_id'    => $barberoId,
                    'servicios_map' => $mapaServicios
                ];
                $sesion->save();

                WhatsAppService::enviarTexto($sesion->telefono, $respuesta, $instancia);
                break;

            // ==========================================
            // PASO 4: SELECCIÓN DE SERVICIO -> MOSTRAR HORARIOS LIBRES
            // ==========================================
            case 'eligiendo_servicio':
                $datos = $sesion->datos_temporales;
                $mapa = $datos['servicios_map'] ?? [];
                $opcion = (int) $mensaje;

                if (!isset($mapa[$opcion])) {
                    WhatsAppService::enviarTexto($sesion->telefono, "⚠️ Por favor ingresa un número de servicio válido.", $instancia);
                    return;
                }

                $servicioId = $mapa[$opcion];
                $datos['servicio_id'] = $servicioId;

                // Buscamos los horarios disponibles del barbero seleccionado
                $horarios = HorarioDisponible::where('barbero_id', $datos['barbero_id'])
                    ->where('disponible', true)
                    ->where('fecha', '>=', now()->toDateString())
                    ->orderBy('fecha')
                    ->orderBy('hora_inicio')
                    ->take(5)
                    ->get();

                if ($horarios->isEmpty()) {
                    WhatsAppService::enviarTexto($sesion->telefono, "Lo sentimos, este barbero no tiene horarios libres próximos. Escribe *Menu* para elegir otro barbero.", $instancia);
                    return;
                }

                $mapaHorarios = [];
                $respuesta = "🕒 *Horarios disponibles con tu barbero:*\n\n";
                $i = 1;
                foreach ($horarios as $h) {
                    $respuesta .= "{$i}️⃣ *{$h->fecha}* a las *{$h->hora_inicio}*\n";
                    $mapaHorarios[$i] = $h->id;
                    $i++;
                }
                $respuesta .= "\n_Elige el horario que mejor te acomode (1, 2, etc.):_";

                $datos['horarios_map'] = $mapaHorarios;
                $sesion->paso = 'eligiendo_horario';
                $sesion->datos_temporales = $datos;
                $sesion->save();

                WhatsAppService::enviarTexto($sesion->telefono, $respuesta, $instancia);
                break;

            // ==========================================
            // PASO 5: CONFIRMACIÓN Y NOTIFICACIÓN EXCLUSIVA AL BARBERO
            // ==========================================
            case 'eligiendo_horario':
                $datos = $sesion->datos_temporales;
                $mapa = $datos['horarios_map'] ?? [];
                $opcion = (int) $mensaje;

                if (!isset($mapa[$opcion])) {
                    WhatsAppService::enviarTexto($sesion->telefono, "⚠️ Horario no válido. Selecciona uno de la lista.", $instancia);
                    return;
                }

                $horarioId = $mapa[$opcion];
                $horario = HorarioDisponible::find($horarioId);

                if (!$horario || !$horario->disponible) {
                    WhatsAppService::enviarTexto($sesion->telefono, "Ese horario acaba de ser ocupado. Por favor escribe *Menu* para iniciar nuevamente.", $instancia);
                    return;
                }

                // Ocupamos el horario y creamos la cita
                $barbero = User::find($datos['barbero_id']);
                $servicio = Servicio::find($datos['servicio_id']);

                DB::transaction(function () use ($horario, $barberia, $cliente, $barbero, $servicio) {
                    $horario->disponible = false;
                    $horario->save();

                    Cita::create([
                        'barberia_id'          => $barberia->id,
                        'cliente_id'           => $cliente->id,
                        'barbero_id'           => $barbero->id,
                        'servicio_id'          => $servicio->id,
                        'fecha'                => $horario->fecha,
                        'hora_inicio'          => $horario->hora_inicio,
                        'hora_fin'             => $horario->hora_fin,
                        'estado'               => 'confirmada',
                        'recordatorio_enviado' => false,
                    ]);
                });

                // 1. Mensaje de confirmación al CLIENTE
                $msjCliente = "🎉 *¡Cita Confirmada con Éxito!*\n\n"
                            . "📍 *Barbería:* {$barberia->nombre}\n"
                            . "💈 *Barbero:* {$barbero->name}\n"
                            . "✂️ *Servicio:* {$servicio->nombre}\n"
                            . "📅 *Fecha:* {$horario->fecha}\n"
                            . "⏰ *Hora:* {$horario->hora_inicio}\n"
                            . "📌 *Dirección:* {$barberia->direccion}\n\n"
                            . "¡Te esperamos puntual! Si deseas volver al inicio escribe *Hola*.";

                WhatsAppService::enviarTexto($sesion->telefono, $msjCliente, $instancia);

                // 2. NOTIFICACIÓN EXCLUSIVA AL CELULAR DEL BARBERO SELECCIONADO
                // Solo le llega al barbero elegido, el otro barbero no recibe nada
                if (!empty($barbero->telefono)) {
                    $msjBarbero = "🔔 *¡NUEVA CITA AGENDADA!*\n\n"
                                . "Hola *{$barbero->name}*, tienes una nueva cita agendada por WhatsApp:\n\n"
                                . "👤 *Cliente:* {$cliente->name}\n"
                                . "📱 *Teléfono:* +{$cliente->telefono}\n"
                                . "✂️ *Servicio:* {$servicio->nombre}\n"
                                . "📅 *Fecha:* {$horario->fecha}\n"
                                . "⏰ *Hora:* {$horario->hora_inicio}\n";

                    WhatsAppService::enviarTexto($barbero->telefono, $msjBarbero, $instancia);
                }

                // Reiniciamos la sesión del cliente
                $sesion->paso = 'inicio';
                $sesion->datos_temporales = null;
                $sesion->save();
                break;
        }
    }
}