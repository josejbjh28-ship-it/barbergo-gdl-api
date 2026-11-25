<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\GaleriaBarbero;
use App\Models\HorarioDisponible;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CitaController extends Controller
{
    // Agenda del barbero (aplica para admin y superadmin)
    public function indexBarbero()
    {
        $user = Auth::user();
        $citas = Cita::where('barbero_id', $user->id)
            ->with(['cliente', 'servicio'])
            ->orderBy('fecha', 'asc')
            ->orderBy('hora_inicio', 'asc')
            ->get();

        $horarios = HorarioDisponible::where('barbero_id', $user->id)
            ->orderBy('fecha', 'asc')
            ->orderBy('hora_inicio', 'asc')
            ->get();

        $galeria = GaleriaBarbero::where('barbero_id', $user->id)->latest()->get();

        return view('barbero.citas', compact('citas', 'horarios', 'galeria', 'user'));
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
        }

        return back()->with('success', "Cita actualizada a estado: {$cita->estado}.");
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
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'foto.required' => 'Debes seleccionar una foto o logo para tu perfil.',
            'foto.image' => 'El archivo debe ser una imagen válida (JPG, PNG o WEBP).',
            'foto.max' => 'La imagen no debe superar los 4 MB.',
        ]);

        $user = Auth::user();
        $file = $request->file('foto');
        $filename = 'barbero_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/perfiles'), $filename);

        $user->foto = 'uploads/perfiles/' . $filename;
        $user->save();

        return back()->with('success', '¡Foto de barbero actualizada correctamente! Ya es visible para el Superadmin y los clientes.');
    }

    public function uploadGaleria(Request $request)
    {
        $request->validate([
            'archivo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4', 'max:15360'],
        ], [
            'archivo.mimes' => 'Formato no permitido. Solo se aceptan imágenes JPG, PNG, WEBP o videos MP4.',
            'archivo.max' => 'El archivo supera el límite máximo permitido de 15 MB.',
        ]);

        $file = $request->file('archivo');
        $ext = strtolower($file->getClientOriginalExtension());
        $tipo = $ext === 'mp4' ? 'video' : 'imagen';
        $filename = 'work_' . Auth::id() . '_' . time() . '.' . $ext;
        $file->move(public_path('uploads/galeria'), $filename);

        GaleriaBarbero::create([
            'barbero_id' => Auth::id(),
            'archivo' => 'uploads/galeria/' . $filename,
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
