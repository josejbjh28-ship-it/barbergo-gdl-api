<?php

namespace App\Http\Controllers\Api;

use App\Models\Cita;
use App\Models\HorarioDisponible;
use App\Models\Servicio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CitaController extends BaseApiController
{
    /**
     * Listar citas según el rol del usuario autenticado.
     * GET /api/v1/citas
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('No tienes barbería asignada.', 403);
        }

        $query = Cita::with(['cliente:id,name,email,telefono,foto', 'barbero:id,name,telefono,foto', 'servicio', 'resena'])
            ->orderBy('fecha', 'desc')
            ->orderBy('hora_inicio', 'desc');

        if ($user->rol === 'cliente') {
            $query->where('cliente_id', $user->id);
        } elseif ($user->rol === 'admin') {
            $query->where('barbero_id', $user->id);
        }
        // superadmin ve todas las citas de su barbería (filtrado por TenantScope)
        // dueno_software ve todas

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('fecha')) {
            $query->where('fecha', $request->fecha);
        }

        $citas = $query->paginate($request->input('per_page', 20));

        return $this->respondOk($citas);
    }

    /**
     * Reservar una cita (Cliente).
     * POST /api/v1/citas
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'cliente') {
            return $this->respondForbidden('Solo clientes pueden reservar citas mediante este endpoint.');
        }

        if (!$user->barberia_id) {
            return $this->respondError('Debes vincularte a una barbería antes de agendar citas.', 403);
        }

        $validator = Validator::make($request->all(), [
            'barbero_id' => ['required', 'integer'],
            'servicio_id' => ['required', 'integer'],
            'horario_id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al reservar cita.', 422, $validator->errors());
        }

        // 1. Validar barbero
        $barbero = User::where('id', $request->barbero_id)
            ->where('barberia_id', $user->barberia_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->first();

        if (!$barbero) {
            return $this->respondError('El barbero seleccionado no pertenece a tu barbería.', 404);
        }

        // 2. Validar servicio
        $servicio = Servicio::where('id', $request->servicio_id)
            ->where('barberia_id', $user->barberia_id)
            ->where('activo', true)
            ->first();

        if (!$servicio) {
            return $this->respondError('El servicio seleccionado no está disponible en tu barbería.', 404);
        }

        DB::beginTransaction();
        try {
            // 3. Concurrencia segura: Bloquear registro de horario
            $horario = HorarioDisponible::where('id', $request->horario_id)
                ->where('barbero_id', $request->barbero_id)
                ->where('barberia_id', $user->barberia_id)
                ->lockForUpdate()
                ->first();

            if (!$horario || !$horario->disponible) {
                DB::rollBack();
                return $this->respondError('El horario seleccionado ya fue apartado por otro cliente.', 409);
            }

            // 4. Validar fecha/hora futura
            $fechaHora = Carbon::parse($horario->fecha . ' ' . $horario->hora_inicio);
            if ($fechaHora->isPast()) {
                DB::rollBack();
                return $this->respondError('No es posible agendar en horarios pasados.', 422);
            }

            // 5. Verificar que no exista otra cita activa
            $solapada = Cita::where('barbero_id', $request->barbero_id)
                ->where('fecha', $horario->fecha)
                ->where('hora_inicio', $horario->hora_inicio)
                ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
                ->exists();

            if ($solapada) {
                DB::rollBack();
                return $this->respondError('Ya existe una cita activa en este bloque.', 409);
            }

            $horario->disponible = false;
            $horario->save();

            $cita = Cita::create([
                'barberia_id' => $user->barberia_id,
                'cliente_id' => $user->id,
                'barbero_id' => $request->barbero_id,
                'servicio_id' => $servicio->id,
                'fecha' => $horario->fecha,
                'hora_inicio' => $horario->hora_inicio,
                'hora_fin' => $horario->hora_fin,
                'estado' => 'pendiente',
                'recordatorio_enviado' => false,
            ]);

            DB::commit();

            return $this->respondCreated($cita->load(['barbero:id,name,telefono', 'servicio']), 'Cita reservada con éxito.');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondError('Error interno al procesar reservación: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Consultar detalle de una cita.
     * GET /api/v1/citas/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $cita = Cita::with(['cliente', 'barbero', 'servicio', 'resena'])->findOrFail($id);

        if ($user->rol === 'cliente' && $cita->cliente_id !== $user->id) {
            return $this->respondForbidden('No puedes consultar citas de otros clientes.');
        }

        if ($user->rol === 'admin' && $cita->barbero_id !== $user->id) {
            return $this->respondForbidden('No tienes acceso a esta cita.');
        }

        return $this->respondOk($cita);
    }

    /**
     * Actualizar estado de una cita (Barbero / Superadmin).
     * PATCH /api/v1/citas/{id}/estado
     */
    public function updateEstado(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (!$user || !in_array($user->rol, ['superadmin', 'admin', 'dueno_software'])) {
            return $this->respondForbidden('Solo barberos y administradores pueden modificar el estado de las citas.');
        }

        $validator = Validator::make($request->all(), [
            'estado' => ['required', 'in:pendiente,confirmada,en_proceso,cancelada,completada'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Estado inválido.', 422, $validator->errors());
        }

        $query = Cita::where('id', $id);
        if ($user->rol === 'admin') {
            $query->where('barbero_id', $user->id);
        }
        $cita = $query->firstOrFail();

        // Validar transiciones
        $transicionesValidas = [
            'pendiente' => ['confirmada', 'en_proceso', 'cancelada'],
            'confirmada' => ['en_proceso', 'completada', 'cancelada'],
            'en_proceso' => ['completada', 'cancelada'],
            'completada' => [],
            'cancelada' => [],
        ];

        if (!in_array($request->estado, $transicionesValidas[$cita->estado] ?? [])) {
            return $this->respondError("Transición de estado no permitida de '{$cita->estado}' a '{$request->estado}'.", 409);
        }

        $cita->estado = $request->estado;
        $cita->save();

        if ($request->estado === 'cancelada') {
            HorarioDisponible::where('barbero_id', $cita->barbero_id)
                ->where('fecha', $cita->fecha)
                ->where('hora_inicio', $cita->hora_inicio)
                ->update(['disponible' => true]);
        }

        return $this->respondOk($cita, "Estado de cita actualizado a '{$cita->estado}'.");
    }

    /**
     * Cancelar cita y liberar disponibilidad (Cliente o Barbero).
     * POST /api/v1/citas/{id}/cancelar
     */
    public function cancelar(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $cita = Cita::findOrFail($id);

        if ($user->rol === 'cliente' && $cita->cliente_id !== $user->id) {
            return $this->respondForbidden('Solo puedes cancelar tus propias citas.');
        }

        if ($user->rol === 'admin' && $cita->barbero_id !== $user->id) {
            return $this->respondForbidden('No tienes permiso sobre esta cita.');
        }

        if (!in_array($cita->estado, ['pendiente', 'confirmada'])) {
            return $this->respondError('Solo se pueden cancelar citas en estado pendiente o confirmada.', 409);
        }

        $cita->estado = 'cancelada';
        $cita->save();

        HorarioDisponible::where('barbero_id', $cita->barbero_id)
            ->where('fecha', $cita->fecha)
            ->where('hora_inicio', $cita->hora_inicio)
            ->update(['disponible' => true]);

        return $this->respondOk($cita, 'Cita cancelada exitosamente y horario liberado.');
    }
}
