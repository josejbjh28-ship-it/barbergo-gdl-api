<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\GaleriaBarbero;
use App\Models\HorarioDisponible;
use App\Models\BarberoHorarioSemanal;
use App\Models\BarberoBloqueo;
use App\Services\DisponibilidadService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CitaController extends Controller
{
    // Agenda del barbero (aplica para admin y superadmin)
    public function indexBarbero()
    {
        $user = Auth::user();
        DisponibilidadService::asegurarHorariosPorDefecto($user);

        $citas = Cita::where('barbero_id', $user->id)
            ->with(['cliente', 'servicio'])
            ->orderBy('fecha', 'asc')
            ->orderBy('hora_inicio', 'asc')
            ->get();

        $horariosSemanales = BarberoHorarioSemanal::where('barbero_id', $user->id)
            ->orderBy('dia_semana', 'asc')
            ->get();

        $bloqueos = BarberoBloqueo::where('barbero_id', $user->id)
            ->where('fecha', '>=', now()->toDateString())
            ->orderBy('fecha', 'asc')
            ->get();

        $horarios = HorarioDisponible::where('barbero_id', $user->id)
            ->orderBy('fecha', 'asc')
            ->orderBy('hora_inicio', 'asc')
            ->get();

        $galeria = GaleriaBarbero::where('barbero_id', $user->id)->latest()->get();
        $serviciosBarberia = \App\Models\Servicio::where('barberia_id', $user->barberia_id)->where('activo', true)->get();

        return view('barbero.citas', compact('citas', 'horarios', 'horariosSemanales', 'bloqueos', 'galeria', 'user', 'serviciosBarberia'));
    }

    public function guardarHorarioSemanal(Request $request)
    {
        $user = Auth::user();
        $diasData = $request->input('dias', []);

        foreach ($diasData as $dia => $datos) {
            $esLaborable = isset($datos['activo']) && $datos['activo'] == '1';
            $horaInicio = $datos['hora_inicio'] ?? '10:00:00';
            $horaFin = $datos['hora_fin'] ?? '20:00:00';

            BarberoHorarioSemanal::updateOrCreate(
                [
                    'barbero_id' => $user->id,
                    'dia_semana' => (int) $dia,
                ],
                [
                    'barberia_id' => $user->barberia_id,
                    'hora_inicio' => strlen($horaInicio) === 5 ? $horaInicio . ':00' : $horaInicio,
                    'hora_fin' => strlen($horaFin) === 5 ? $horaFin . ':00' : $horaFin,
                    'es_laborable' => $esLaborable,
                ]
            );
        }

        return back()->with('success', '¡Horario semanal de trabajo actualizado correctamente!');
    }

    public function storeBloqueo(Request $request)
    {
        $request->validate([
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'tipo_bloqueo' => ['required', 'in:dia_completo,horas_especificas'],
            'hora_inicio' => ['nullable', 'required_if:tipo_bloqueo,horas_especificas', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'required_if:tipo_bloqueo,horas_especificas', 'date_format:H:i', 'after:hora_inicio'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ], [
            'fecha.after_or_equal' => 'No puedes registrar descansos o bloqueos en fechas pasadas.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ]);

        $user = Auth::user();
        $esDiaCompleto = $request->tipo_bloqueo === 'dia_completo';

        BarberoBloqueo::create([
            'barberia_id' => $user->barberia_id,
            'barbero_id' => $user->id,
            'fecha' => $request->fecha,
            'hora_inicio' => $esDiaCompleto ? null : (strlen($request->hora_inicio) === 5 ? $request->hora_inicio . ':00' : $request->hora_inicio),
            'hora_fin' => $esDiaCompleto ? null : (strlen($request->hora_fin) === 5 ? $request->hora_fin . ':00' : $request->hora_fin),
            'motivo' => $request->motivo ?: ($esDiaCompleto ? 'Día de descanso' : 'Horas no laborables'),
        ]);

        return back()->with('success', '¡Día de descanso o bloqueo registrado con éxito!');
    }

    public function destroyBloqueo($id)
    {
        BarberoBloqueo::where('barbero_id', Auth::id())->findOrFail($id)->delete();
        return back()->with('success', 'Día de descanso o bloqueo eliminado.');
    }

    public function cambiarEstado(Request $request, $id)
    {
        $request->validate([
            'estado' => ['required', 'in:pendiente,confirmada,en_proceso,cancelada,completada'],
        ]);

        $cita = Cita::where('barbero_id', Auth::id())->findOrFail($id);

        // Reglas de transición de estados
        $transicionesValidas = [
            'pendiente' => ['confirmada', 'en_proceso', 'cancelada'],
            'confirmada' => ['en_proceso', 'completada', 'cancelada'],
            'en_proceso' => ['completada', 'cancelada'],
            'completada' => [],
            'cancelada' => [],
        ];

        if (!in_array($request->estado, $transicionesValidas[$cita->estado] ?? [])) {
            return back()->withErrors([
                'error' => "Transición no permitida: no se puede cambiar de '{$cita->estado}' a '{$request->estado}'."
            ]);
        }

        $cita->estado = $request->estado;
        $cita->save();

        if ($request->estado === 'cancelada') {
            HorarioDisponible::where('barbero_id', $cita->barbero_id)
                ->where('fecha', $cita->fecha)
                ->where('hora_inicio', $cita->hora_inicio)
                ->update(['disponible' => true]);

            WhatsAppService::notificarCancelacionBarbero($cita, 'Barbero');
        }

        return back()->with('success', "Cita actualizada a estado: {$cita->estado}.");
    }

    public function registrarCitaPresencial(Request $request)
    {
        $request->validate([
            'cliente_nombre' => ['required', 'string', 'max:255'],
            'servicio_id' => ['required', 'integer'],
            'hora_inicio' => ['required', 'date_format:H:i'],
        ]);

        $user = Auth::user();
        $servicio = \App\Models\Servicio::where('id', $request->servicio_id)
            ->where('barberia_id', $user->barberia_id)
            ->firstOrFail();

        $fecha = now()->toDateString();
        $horaInicio = strlen($request->hora_inicio) === 5 ? $request->hora_inicio . ':00' : $request->hora_inicio;
        $duracion = (int) $servicio->duracion_minutos;
        $horaFin = \Carbon\Carbon::parse($fecha . ' ' . $horaInicio)->addMinutes($duracion)->format('H:i:s');

        // Buscar o crear usuario genérico / cliente para la cita presencial
        $emailFicticio = 'presencial_' . time() . '_' . rand(100, 999) . '@barbershop.local';
        $cliente = \App\Models\User::firstOrCreate(
            ['email' => 'cliente_local_' . $user->barberia_id . '@barbershop.local'],
            [
                'name' => 'Cliente Presencial Local',
                'password' => \Illuminate\Support\Facades\Hash::make('local123'),
                'rol' => 'cliente',
                'barberia_id' => $user->barberia_id,
            ]
        );

        Cita::create([
            'barberia_id' => $user->barberia_id,
            'cliente_id' => $cliente->id,
            'barbero_id' => $user->id,
            'servicio_id' => $servicio->id,
            'fecha' => $fecha,
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'estado' => 'en_proceso',
            'recordatorio_enviado' => false,
        ]);

        return back()->with('success', "¡Cita presencial de '{$request->cliente_nombre}' registrada de {$request->hora_inicio} a " . substr($horaFin, 0, 5) . "! Este horario quedó bloqueado de inmediato para los clientes web.");
    }

    public function storeHorario(Request $request)
    {
        $data = $request->validate([
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ], [
            'fecha.after_or_equal' => 'No puedes registrar horarios en fechas pasadas.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ]);

        // Si la fecha es hoy, validar que la hora_inicio no haya pasado
        if ($data['fecha'] === now()->toDateString() && $data['hora_inicio'] <= now()->format('H:i')) {
            return back()->withErrors(['hora_inicio' => 'No puedes registrar un horario en una hora que ya transcurrió hoy.']);
        }

        // Prevenir solapamiento o duplicados de horarios para el mismo barbero
        $solapado = HorarioDisponible::where('barbero_id', Auth::id())
            ->where('fecha', $data['fecha'])
            ->where(function ($query) use ($data) {
                $inicio = $data['hora_inicio'] . ':00';
                $fin = $data['hora_fin'] . ':00';
                $query->where(function ($q) use ($inicio, $fin) {
                    $q->where('hora_inicio', '<', $fin)
                      ->where('hora_fin', '>', $inicio);
                });
            })
            ->exists();

        if ($solapado) {
            return back()->withErrors([
                'hora_inicio' => 'Ya existe un horario programado que se solapa o coincide con este intervalo.'
            ]);
        }

        HorarioDisponible::create([
            'barberia_id' => Auth::user()->barberia_id,
            'barbero_id' => Auth::id(),
            'fecha' => $data['fecha'],
            'hora_inicio' => strlen($data['hora_inicio']) === 5 ? $data['hora_inicio'] . ':00' : $data['hora_inicio'],
            'hora_fin' => strlen($data['hora_fin']) === 5 ? $data['hora_fin'] . ':00' : $data['hora_fin'],
            'disponible' => true,
        ]);

        return back()->with('success', 'Bloque de horario disponible agregado exitosamente.');
    }

    public function destroyHorario($id)
    {
        HorarioDisponible::where('barbero_id', Auth::id())->findOrFail($id)->delete();
        return back()->with('success', 'Horario eliminado.');
    }

    public function updateFoto(Request $request)
    {
        $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ], [
            'foto.required' => 'Debes seleccionar una foto o logo para tu perfil.',
            'foto.mimes' => 'Formato de imagen no válido. Se aceptan JPG, PNG, WEBP, AVIF, GIF, HEIC y más.',
            'foto.max' => 'La imagen no debe superar los 10 MB.',
        ]);

        $user = Auth::user();
        $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('foto'), 'perfiles', 'barbero_' . $user->id);

        if (!empty($user->foto_public_id) && $saved['public_id']) {
            \App\Services\CloudinaryService::destroy($user->foto_public_id);
        }

        $user->foto = $saved['path'];
        $user->foto_public_id = $saved['public_id'];
        $user->save();

        return back()->with('success', '¡Foto de barbero actualizada correctamente! Ya es visible para el Superadmin y los clientes.');
    }

    public function uploadGaleria(Request $request)
    {
        $request->validate([
            'archivo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,mp4,mov,webm', 'max:20480'],
        ], [
            'archivo.mimes' => 'Formato no permitido. Se aceptan imágenes (JPG, PNG, WEBP, AVIF, GIF, HEIC) o videos (MP4, MOV, WEBM).',
            'archivo.max' => 'El archivo supera el límite máximo permitido de 20 MB.',
        ]);

        $file = $request->file('archivo');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $tipo = in_array($ext, ['mp4', 'mov', 'webm'], true) ? 'video' : 'imagen';
        $saved = \App\Services\CloudinaryService::uploadOrLocal($file, 'galeria', 'work_' . Auth::id());

        GaleriaBarbero::create([
            'barbero_id' => Auth::id(),
            'archivo' => $saved['path'],
            'public_id' => $saved['public_id'],
            'tipo' => $tipo,
        ]);

        return back()->with('success', 'Trabajo subido a tu portafolio correctamente.');
    }

    public function destroyGaleria($id)
    {
        GaleriaBarbero::where('barbero_id', Auth::id())->findOrFail($id)->delete();
        return back()->with('success', 'Archivo eliminado de tu galería.');
    }
}
