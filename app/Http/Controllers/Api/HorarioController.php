<?php

namespace App\Http\Controllers\Api;

use App\Models\HorarioDisponible;
use App\Models\Servicio;
use App\Models\User;
use App\Services\DisponibilidadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HorarioController extends BaseApiController
{
    /**
     * Listar horarios disponibles (tanto legacy como calculados dinámicamente si se envía servicio_id).
     * GET /api/v1/horarios?barbero_id=1&fecha=2026-11-26&servicio_id=1
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('Debes estar vinculado a una barbería.', 403);
        }

        // Si se provee servicio_id, barbero_id y fecha, se calcula la disponibilidad dinámica
        if ($request->filled('servicio_id') && $request->filled('barbero_id') && $request->filled('fecha')) {
            $barbero = User::find($request->barbero_id);
            $servicio = Servicio::find($request->servicio_id);

            if ($barbero && $servicio) {
                $turnos = DisponibilidadService::obtenerTurnosDisponibles($barbero, $request->fecha, $servicio);
                return $this->respondOk([
                    'modo' => 'dinamico_por_duracion',
                    'servicio' => $servicio->nombre,
                    'duracion_minutos' => $servicio->duracion_minutos,
                    'fecha' => $request->fecha,
                    'turnos' => $turnos,
                ]);
            }
        }

        $query = HorarioDisponible::where('disponible', true)
            ->where('fecha', '>=', now()->toDateString())
            ->with(['barbero:id,name,foto']);

        if ($request->filled('barbero_id')) {
            $query->where('barbero_id', $request->barbero_id);
        }

        if ($request->filled('fecha')) {
            $query->where('fecha', $request->fecha);
        }

        $horarios = $query->orderBy('fecha', 'asc')
            ->orderBy('hora_inicio', 'asc')
            ->get()
            ->filter(function ($h) {
                // Filtrar horas pasadas si la fecha es hoy
                if ($h->fecha === now()->toDateString()) {
                    return $h->hora_inicio > now()->format('H:i:s');
                }
                return true;
            })
            ->values();

        return $this->respondOk($horarios);
    }

    /**
     * Registrar un nuevo horario disponible (Barbero o Superadmin).
     * POST /api/v1/horarios
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!in_array($user->rol, ['superadmin', 'admin'])) {
            return $this->respondForbidden('Solo barberos y administradores pueden publicar horarios.');
        }

        $validator = Validator::make($request->all(), [
            'barbero_id' => ['nullable', 'integer'],
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ], [
            'fecha.after_or_equal' => 'No puedes registrar horarios en fechas pasadas.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al crear horario.', 422, $validator->errors());
        }

        $barberoId = $user->id;
        if ($user->rol === 'superadmin' && $request->filled('barbero_id')) {
            $barberoId = (int)$request->barbero_id;
        }

        // Si la fecha es hoy, validar que la hora no haya pasado
        if ($request->fecha === now()->toDateString() && $request->hora_inicio <= now()->format('H:i')) {
            return $this->respondError('No puedes registrar un horario en una hora que ya transcurrió hoy.', 422);
        }

        // Prevenir solapamientos
        $solapado = HorarioDisponible::where('barbero_id', $barberoId)
            ->where('fecha', $request->fecha)
            ->where(function ($query) use ($request) {
                $inicio = $request->hora_inicio . ':00';
                $fin = $request->hora_fin . ':00';
                $query->where(function ($q) use ($inicio, $fin) {
                    $q->where('hora_inicio', '<', $fin)
                      ->where('hora_fin', '>', $inicio);
                });
            })
            ->exists();

        if ($solapado) {
            return $this->respondError('Ya existe un horario programado que se solapa con este intervalo.', 409);
        }

        $horario = HorarioDisponible::create([
            'barberia_id' => $user->barberia_id,
            'barbero_id' => $barberoId,
            'fecha' => $request->fecha,
            'hora_inicio' => $request->hora_inicio,
            'hora_fin' => $request->hora_fin,
            'disponible' => true,
        ]);

        return $this->respondCreated($horario, 'Bloque de horario disponible registrado.');
    }

    /**
     * Eliminar bloque de horario.
     * DELETE /api/v1/horarios/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $query = HorarioDisponible::where('id', $id);

        if ($user->rol !== 'dueno_software' && $user->rol !== 'superadmin') {
            $query->where('barbero_id', $user->id);
        }

        $horario = $query->first();
        if (!$horario) {
            return $this->respondNotFound('Horario no encontrado o no te pertenece.');
        }

        $horario->delete();
        return $this->respondOk(null, 'Horario eliminado correctamente.');
    }
}
