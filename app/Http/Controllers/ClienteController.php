<?php

namespace App\Http\Controllers;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\HorarioDisponible;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Servicio;
use App\Models\User;
use App\Services\DisponibilidadService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClienteController extends Controller
{
    public function inicio()
    {
        $user = Auth::user();
        $barberia = Barberia::findOrFail($user->barberia_id);
        $barberos = User::where('barberia_id', $barberia->id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->with(['galeria', 'resenasRecibidas.cliente'])
            ->get();
        $servicios = Servicio::where('barberia_id', $barberia->id)
            ->where('activo', true)
            ->get();

        return view('cliente.inicio', compact('barberia', 'barberos', 'servicios'));
    }

    public function agendarForm()
    {
        $user = Auth::user();
        $barberiaId = $user->barberia_id;

        // Comprobar si ya tiene una cita activa
        $citaActiva = Cita::where('cliente_id', $user->id)
            ->whereIn('estado', ['confirmada', 'en_proceso', 'pendiente'])
            ->where('fecha', '>=', now()->toDateString())
            ->first();

        $barberos = User::where('barberia_id', $barberiaId)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->get();

        foreach ($barberos as $b) {
            DisponibilidadService::asegurarHorariosPorDefecto($b);
        }

        $servicios = Servicio::where('barberia_id', $barberiaId)->where('activo', true)->get();

        return view('cliente.agendar', compact('barberos', 'servicios', 'citaActiva'));
    }

    /**
     * Endpoint AJAX para consultar turnos disponibles calculados dinámicamente según la duración del servicio.
     */
    public function consultarTurnosDisponibles(Request $request)
    {
        $request->validate([
            'barbero_id' => ['required', 'integer'],
            'servicio_id' => ['required', 'integer'],
            'fecha' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $user = Auth::user();

        $barbero = User::where('id', $request->barbero_id)
            ->where('barberia_id', $user->barberia_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->firstOrFail();

        $servicio = Servicio::where('id', $request->servicio_id)
            ->where('barberia_id', $user->barberia_id)
            ->where('activo', true)
            ->firstOrFail();

        $turnos = DisponibilidadService::obtenerTurnosDisponibles($barbero, $request->fecha, $servicio);

        return response()->json([
            'success' => true,
            'fecha' => $request->fecha,
            'servicio' => $servicio->nombre,
            'duracion_minutos' => $servicio->duracion_minutos,
            'turnos' => $turnos,
            'total' => count($turnos),
        ]);
    }

    public function agendarStore(Request $request)
    {
        // Compatibilidad con solicitud legacy mediante horario_id (usado en tests y flujos antiguos)
        if ($request->filled('horario_id') && (!$request->filled('fecha') || !$request->filled('hora_inicio'))) {
            $h = HorarioDisponible::find($request->horario_id);
            if ($h) {
                $request->merge([
                    'fecha' => $h->fecha,
                    'hora_inicio' => substr($h->hora_inicio, 0, 5),
                    'hora_fin' => substr($h->hora_fin, 0, 5),
                ]);
            }
        }

        $request->validate([
            'barbero_id' => ['required', 'integer'],
            'servicio_id' => ['required', 'integer'],
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'date_format:H:i'],
            'horario_id' => ['nullable', 'integer'],
        ]);

        $user = Auth::user();

        // REGLA: Cada cliente solo puede tener una cita activa a la vez (cuenta personal privada)
        $citaActivaExistente = Cita::where('cliente_id', $user->id)
            ->whereIn('estado', ['confirmada', 'en_proceso', 'pendiente'])
            ->where('fecha', '>=', now()->toDateString())
            ->first();

        if ($citaActivaExistente) {
            return back()->withErrors([
                'error' => 'Ya tienes una cita agendada (' . $citaActivaExistente->fecha . ' a las ' . substr($citaActivaExistente->hora_inicio, 0, 5) . ' hrs). Tu cuenta es personal y privada, solo puedes tener una cita activa a la vez. Si necesitas cambiarla, cancela la actual primero.'
            ]);
        }

        // 1. Validar que el barbero pertenezca a la misma barbería del cliente
        $barbero = User::where('id', $request->barbero_id)
            ->where('barberia_id', $user->barberia_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->first();

        if (!$barbero) {
            return back()->withErrors(['error' => 'El barbero seleccionado no pertenece a tu barbería asignada.']);
        }

        // 2. Validar que el servicio pertenezca a la barbería y esté activo
        $servicio = Servicio::where('id', $request->servicio_id)
            ->where('barberia_id', $user->barberia_id)
            ->where('activo', true)
            ->first();

        if (!$servicio) {
            return back()->withErrors(['error' => 'El servicio seleccionado no está disponible o no pertenece a tu barbería.']);
        }

        $duracion = (int) $servicio->duracion_minutos;
        $horaInicio = strlen($request->hora_inicio) === 5 ? $request->hora_inicio . ':00' : $request->hora_inicio;
        $horaFin = Carbon::parse($request->fecha . ' ' . $horaInicio)->addMinutes($duracion)->format('H:i:s');

        // Validar fecha y hora futura
        $fechaHoraInicio = Carbon::parse($request->fecha . ' ' . $horaInicio);
        if ($fechaHoraInicio->isPast()) {
            return back()->withErrors(['error' => 'No es posible agendar una cita en una fecha u hora que ya transcurrió.']);
        }

        DB::beginTransaction();
        try {
            // Si vino horario_id de la tabla horarios_disponibles, bloquearlo y marcarlo no disponible
            if ($request->filled('horario_id')) {
                $bloqueLegacy = HorarioDisponible::where('id', $request->horario_id)
                    ->lockForUpdate()
                    ->first();
                if ($bloqueLegacy) {
                    $bloqueLegacy->disponible = false;
                    $bloqueLegacy->save();
                }
            }

            // Verificar si el barbero ya tiene una cita activa que se solape con este intervalo
            $solapada = Cita::where('barbero_id', $request->barbero_id)
                ->where('fecha', $request->fecha)
                ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
                ->where(function ($q) use ($horaInicio, $horaFin) {
                    $q->where('hora_inicio', '<', $horaFin)
                      ->where('hora_fin', '>', $horaInicio);
                })
                ->lockForUpdate()
                ->exists();

            if ($solapada) {
                DB::rollBack();
                return back()->withErrors(['error' => 'El turno seleccionado se acaba de ocupar. Por favor selecciona otro horario libre.']);
            }

            $cita = Cita::create([
                'barberia_id' => $user->barberia_id,
                'cliente_id' => $user->id,
                'barbero_id' => $request->barbero_id,
                'servicio_id' => $servicio->id,
                'fecha' => $request->fecha,
                'hora_inicio' => $horaInicio,
                'hora_fin' => $horaFin,
                'estado' => 'confirmada', // Cita directa confirmada de inmediato
                'recordatorio_enviado' => false,
            ]);

            DB::commit();

            // 1. Notificar confirmación por WhatsApp al Cliente (desde la instancia de la barbería)
            $barberia = $user->barberia;
            $instanciaBarberia = $barberia->whatsapp_instancia ?: 'default';

            if (!empty($user->telefono)) {
                $msjCliente = "✅ *¡Cita Confirmada en {$barberia->nombre}!* 💈\n\n"
                            . "📅 *Fecha:* {$cita->fecha}\n"
                            . "⏰ *Hora:* " . substr($cita->hora_inicio, 0, 5) . " hrs\n"
                            . "✂️ *Servicio:* {$servicio->nombre}\n"
                            . "👤 *Barbero:* {$barbero->name}\n\n"
                            . "Te enviaremos un recordatorio 30 minutos antes. ¡Nos vemos pronto!";

                WhatsAppService::enviarACliente($user->telefono, $msjCliente, $instanciaBarberia, $barbero->whatsapp_instancia ?? null);
            }

            // 2. Notificar al Chat Privado del Barbero (desde la barbería o directo a su WhatsApp personal)
            if (!empty($barbero->telefono)) {
                $msjBarbero = "🔔 *¡NUEVA CITA AGENDADA!* 💈\n\n"
                            . "👤 *Cliente:* {$user->name} (" . ($user->telefono ?: 'Web') . ")\n"
                            . "✂️ *Servicio:* {$servicio->nombre} ({$servicio->duracion_minutos} min)\n"
                            . "📅 *Fecha:* {$cita->fecha}\n"
                            . "⏰ *Horario:* " . substr($cita->hora_inicio, 0, 5) . " a " . substr($cita->hora_fin, 0, 5) . " hrs\n\n"
                            . "Ya está confirmada y bloqueada en tu agenda.";

                WhatsAppService::enviarABarbero($barbero, $msjBarbero, $instanciaBarberia);
            }

            return redirect()->route('cliente.citas')->with('success', '¡Cita reservada con éxito! El horario se adaptó automáticamente a los ' . $duracion . ' min del servicio.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'No se pudo procesar la reserva: ' . $e->getMessage()]);
        }
    }

    public function misCitas()
    {
        $citas = Cita::where('cliente_id', Auth::id())
            ->with(['barbero', 'servicio', 'resena'])
            ->orderBy('fecha', 'desc')
            ->orderBy('hora_inicio', 'desc')
            ->get();

        return view('cliente.mis-citas', compact('citas'));
    }

    public function cancelarCita($id)
    {
        $cita = Cita::where('cliente_id', Auth::id())->findOrFail($id);

        if (!in_array($cita->estado, ['pendiente', 'confirmada'])) {
            return back()->withErrors(['error' => 'Solo se pueden cancelar citas pendientes o confirmadas.']);
        }

        $cita->estado = 'cancelada';
        $cita->save();

        HorarioDisponible::where('barbero_id', $cita->barbero_id)
            ->where('fecha', $cita->fecha)
            ->where('hora_inicio', $cita->hora_inicio)
            ->update(['disponible' => true]);

        WhatsAppService::notificarCancelacionBarbero($cita, 'Cliente');

        return back()->with('success', 'Cita cancelada y horario liberado.');
    }

    public function eliminarCita($id)
    {
        $cita = Cita::where('cliente_id', Auth::id())->findOrFail($id);

        if ($cita->estado !== 'cancelada') {
            return back()->withErrors(['error' => 'Solo se pueden borrar citas canceladas del panel.']);
        }

        $cita->delete();

        return back()->with('success', 'Cita cancelada eliminada de tu panel.');
    }

    public function limpiarCanceladas()
    {
        $eliminadas = Cita::where('cliente_id', Auth::id())
            ->where('estado', 'cancelada')
            ->delete();

        if ($eliminadas === 0) {
            return back()->with('success', 'No hay citas canceladas para limpiar.');
        }

        return back()->with('success', "Se borraron {$eliminadas} cita(s) cancelada(s) de tu panel.");
    }

    public function storeResena(Request $request, $citaId)
    {
        $data = $request->validate([
            'calificacion' => ['required', 'integer', 'min:1', 'max:5'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        $cita = Cita::where('cliente_id', Auth::id())
            ->where('estado', 'completada')
            ->findOrFail($citaId);

        if ($cita->resena) {
            return back()->withErrors(['error' => 'Ya calificaste esta cita previamente.']);
        }

        Resena::create([
            'cita_id' => $cita->id,
            'cliente_id' => Auth::id(),
            'barbero_id' => $cita->barbero_id,
            'calificacion' => $data['calificacion'],
            'comentario' => $data['comentario'],
        ]);

        return back()->with('success', '¡Gracias por tu calificación!');
    }

    public function productos()
    {
        $productos = Producto::all();
        return view('cliente.productos', compact('productos'));
    }

    public function contacto()
    {
        $barberia = Barberia::findOrFail(Auth::user()->barberia_id);
        return view('cliente.contacto', compact('barberia'));
    }

    public function perfil()
    {
        $user = Auth::user();
        $barberia = Barberia::findOrFail($user->barberia_id);
        return view('cliente.perfil', compact('user', 'barberia'));
    }

    public function updatePerfil(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'digits:10'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($request->hasFile('foto')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('foto'), 'perfiles', 'avatar_' . $user->id);
            if (!empty($user->foto_public_id) && $saved['public_id']) {
                \App\Services\CloudinaryService::destroy($user->foto_public_id);
            }
            $data['foto'] = $saved['path'];
            $data['foto_public_id'] = $saved['public_id'];
        }

        $user->update($data);
        return back()->with('success', 'Perfil actualizado correctamente.');
    }

    public function desvincularBarberia()
    {
        $user = Auth::user();
        $nombreAnterior = $user->barberia?->nombre ?? 'tu barbería anterior';

        $user->barberia_id = null;
        $user->save();

        return redirect()->route('cliente.vincular')
            ->with('success', "Te desconectaste de {$nombreAnterior}. Ingresa el código de la nueva barbería a la que deseas unirte.");
    }
}
