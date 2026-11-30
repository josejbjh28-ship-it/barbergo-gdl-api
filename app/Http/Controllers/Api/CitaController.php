<?php

namespace App\Http\Controllers\Api;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\HorarioDisponible;
use App\Models\Servicio;
use App\Models\User;
use App\Services\DisponibilidadService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CitaController extends BaseApiController
{
    /**
     * Listar citas según el rol del usuario autenticado (con búsqueda, filtro de estado/fecha y paginación).
     * GET /api/v1/citas
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('No tienes barbería asignada.', 403);
        }

        $query = Cita::with([
            'cliente:id,name,email,telefono,foto',
            'barbero:id,name,telefono,foto',
            'servicio',
            'servicios',
            'resena',
        ])
            ->orderBy('fecha', 'desc')
            ->orderBy('hora_inicio', 'desc');

        if ($user->rol === 'cliente') {
            $query->where('cliente_id', $user->id);
        } elseif ($user->rol === 'admin') {
            $query->where('barbero_id', $user->id);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('fecha')) {
            $query->where('fecha', $request->fecha);
        }
        if ($request->filled('historial') && filter_var($request->historial, FILTER_VALIDATE_BOOLEAN)) {
            $query->whereIn('estado', ['completada', 'cancelada']);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->whereHas('cliente', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"))
                  ->orWhereHas('barbero', fn ($b) => $b->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('servicio', fn ($sv) => $sv->where('nombre', 'like', "%{$s}%"));
            });
        }

        $citas = $query->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return $this->respondOk($citas);
    }

    /**
     * Consultar turnos reales disponibles para un barbero, fecha y uno o varios servicios.
     * GET /api/v1/citas/disponibilidad?barbero_id=2&fecha=2026-12-01&servicios_ids[]=1&servicios_ids[]=2
     */
    public function disponibilidad(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'barbero_id' => ['required', 'integer'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'servicio_id' => ['nullable', 'integer'],
            'servicios_ids' => ['nullable', 'array'],
            'servicios_ids.*' => ['integer'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Parámetros de disponibilidad inválidos.', 422, $validator->errors());
        }

        $barbero = User::where('id', $request->barbero_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->first();

        if (!$barbero) {
            return $this->respondNotFound('Barbero no encontrado.');
        }

        $ids = $request->input('servicios_ids', []);
        if (empty($ids) && $request->filled('servicio_id')) {
            $ids = [(int) $request->servicio_id];
        }

        $duracionTotal = 30;
        $precioTotal = 0;
        $serviciosSeleccionados = collect();

        if (!empty($ids)) {
            $serviciosSeleccionados = Servicio::withoutGlobalScopes()
                ->whereIn('id', $ids)
                ->where('barberia_id', $barbero->barberia_id)
                ->where('activo', true)
                ->get();

            if ($serviciosSeleccionados->isNotEmpty()) {
                $duracionTotal = (int) $serviciosSeleccionados->sum('duracion_minutos');
                $precioTotal = (float) $serviciosSeleccionados->sum('precio');
            }
        }

        $servicioVirtual = new Servicio(['duracion_minutos' => max(15, $duracionTotal)]);
        $turnos = DisponibilidadService::obtenerTurnosDisponibles($barbero, $request->fecha, $servicioVirtual);

        return $this->respondOk([
            'barbero_id' => $barbero->id,
            'barbero_nombre' => $barbero->name,
            'fecha' => $request->fecha,
            'duracion_total_minutos' => $duracionTotal,
            'precio_total' => $precioTotal,
            'turnos' => $turnos,
        ]);
    }

    /**
     * Reservar una cita (Cliente): soporta tanto horario_id (legacy) como fecha + hora_inicio con 1 o varios servicios.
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

        // Determinar servicios seleccionados (1 o varios)
        $serviciosIds = $request->input('servicios_ids', []);
        if (is_string($serviciosIds)) {
            $serviciosIds = array_filter(array_map('intval', explode(',', $serviciosIds)));
        }
        if (empty($serviciosIds) && $request->filled('servicio_id')) {
            $serviciosIds = [(int) $request->servicio_id];
        }

        $usesDynamicSlot = $request->filled('fecha') && $request->filled('hora_inicio') && !$request->filled('horario_id');

        $rules = [
            'barbero_id' => ['required', 'integer'],
        ];
        if ($usesDynamicSlot) {
            $rules['fecha'] = ['required', 'date_format:Y-m-d'];
            $rules['hora_inicio'] = ['required', 'string'];
        } else {
            $rules['horario_id'] = ['required', 'integer'];
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails() || empty($serviciosIds)) {
            $errors = $validator->errors();
            if (empty($serviciosIds)) {
                $errors->add('servicio_id', 'Debes seleccionar al menos un servicio.');
            }
            return $this->respondError('Error de validación al reservar cita.', 422, $errors);
        }

        // 1. Validar barbero
        $barbero = User::where('id', $request->barbero_id)
            ->where('barberia_id', $user->barberia_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->first();

        if (!$barbero) {
            return $this->respondError('El barbero seleccionado no pertenece a tu barbería.', 404);
        }

        // 2. Validar servicio(s)
        $servicios = Servicio::whereIn('id', $serviciosIds)
            ->where('barberia_id', $user->barberia_id)
            ->where('activo', true)
            ->get();

        if ($servicios->isEmpty()) {
            return $this->respondError('El servicio seleccionado no está disponible en tu barbería.', 404);
        }

        $servicioPrincipal = $servicios->first();
        $duracionTotal = max(15, (int) $servicios->sum('duracion_minutos'));

        DB::beginTransaction();
        try {
            if ($usesDynamicSlot) {
                $fecha = $request->fecha;
                $horaInicio = strlen($request->hora_inicio) === 5
                    ? $request->hora_inicio . ':00'
                    : $request->hora_inicio;

                $inicioCarbon = Carbon::parse("{$fecha} {$horaInicio}");
                if ($inicioCarbon->isPast()) {
                    DB::rollBack();
                    return $this->respondError('No es posible agendar en horarios pasados.', 422);
                }

                $horaFin = $inicioCarbon->copy()->addMinutes($duracionTotal)->format('H:i:s');

                // Validar traslape con cualquier cita activa del barbero
                $solapada = Cita::where('barbero_id', $barbero->id)
                    ->where('fecha', $fecha)
                    ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
                    ->where(function ($q) use ($horaInicio, $horaFin) {
                        $q->where('hora_inicio', '<', $horaFin)
                          ->where('hora_fin', '>', $horaInicio);
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($solapada) {
                    DB::rollBack();
                    return $this->respondError('El horario seleccionado ya está ocupado o se traslapa con otra cita.', 409);
                }

                $estadoInicial = 'confirmada';
            } else {
                // Flujo clásico con horario_id
                $horario = HorarioDisponible::where('id', $request->horario_id)
                    ->where('barbero_id', $request->barbero_id)
                    ->where('barberia_id', $user->barberia_id)
                    ->lockForUpdate()
                    ->first();

                if (!$horario || !$horario->disponible) {
                    DB::rollBack();
                    return $this->respondError('El horario seleccionado ya fue apartado por otro cliente.', 409);
                }

                $fechaHora = Carbon::parse($horario->fecha . ' ' . $horario->hora_inicio);
                if ($fechaHora->isPast()) {
                    DB::rollBack();
                    return $this->respondError('No es posible agendar en horarios pasados.', 422);
                }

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

                $fecha = $horario->fecha;
                $horaInicio = $horario->hora_inicio;
                $horaFin = $horario->hora_fin;
                $estadoInicial = 'pendiente';
            }

            $cita = Cita::create([
                'barberia_id' => $user->barberia_id,
                'cliente_id' => $user->id,
                'barbero_id' => $barbero->id,
                'servicio_id' => $servicioPrincipal->id,
                'fecha' => $fecha,
                'hora_inicio' => $horaInicio,
                'hora_fin' => $horaFin,
                'estado' => $estadoInicial,
                'recordatorio_enviado' => false,
            ]);

            // Guardar relación pivote (1 o varios servicios)
            $pivotData = [];
            foreach ($servicios as $sv) {
                $pivotData[$sv->id] = [
                    'precio' => $sv->precio,
                    'duracion_minutos' => $sv->duracion_minutos,
                ];
            }
            $cita->servicios()->sync($pivotData);

            DB::commit();

            // Notificaciones WhatsApp en el flujo dinámico (evita latencia en tests sin WhatsApp configurado)
            if ($usesDynamicSlot && WhatsAppService::getBaseUrl() && WhatsAppService::getApiKey()) {
                $barberia = Barberia::find($user->barberia_id);
                $instanciaBarberia = $barberia?->whatsapp_instancia;
                $nombresServicios = $servicios->pluck('nombre')->implode(' + ');

                if (!empty($user->telefono)) {
                    $msjCliente = "✅ *¡Cita Confirmada en {$barberia->nombre}!* 💈\n\n"
                                . "📅 *Fecha:* {$cita->fecha}\n"
                                . "⏰ *Hora:* " . substr($cita->hora_inicio, 0, 5) . " hrs\n"
                                . "✂️ *Servicio(s):* {$nombresServicios}\n"
                                . "👤 *Barbero:* {$barbero->name}\n\n"
                                . "Te enviaremos un recordatorio 30 minutos antes. ¡Nos vemos pronto!";
                    WhatsAppService::enviarACliente($user->telefono, $msjCliente, $instanciaBarberia, $barbero->whatsapp_instancia ?? null);
                }

                if (!empty($barbero->telefono)) {
                    $msjBarbero = "🔔 *¡NUEVA CITA AGENDADA!* 💈\n\n"
                                . "👤 *Cliente:* {$user->name} (" . ($user->telefono ?: 'Web') . ")\n"
                                . "✂️ *Servicio(s):* {$nombresServicios} ({$duracionTotal} min)\n"
                                . "📅 *Fecha:* {$cita->fecha}\n"
                                . "⏰ *Horario:* " . substr($cita->hora_inicio, 0, 5) . " a " . substr($cita->hora_fin, 0, 5) . " hrs\n\n"
                                . "Ya está confirmada y bloqueada en tu agenda.";
                    WhatsAppService::enviarABarbero($barbero, $msjBarbero, $instanciaBarberia);
                }
            }

            return $this->respondCreated(
                $cita->load(['barbero:id,name,telefono', 'servicio', 'servicios']),
                'Cita reservada con éxito.'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondError('Error interno al procesar reservación: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Modificar / reprogramar una cita existente (Cliente o Admin).
     * PUT /api/v1/citas/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $cita = Cita::findOrFail($id);

        if ($user->rol === 'cliente' && $cita->cliente_id !== $user->id) {
            return $this->respondForbidden('Solo puedes modificar tus propias citas.');
        }
        if ($user->rol === 'admin' && $cita->barbero_id !== $user->id) {
            return $this->respondForbidden('No tienes permiso para modificar esta cita.');
        }

        if (!in_array($cita->estado, ['pendiente', 'confirmada'], true)) {
            return $this->respondError('Solo se pueden modificar citas en estado pendiente o confirmada.', 409);
        }

        $validator = Validator::make($request->all(), [
            'barbero_id' => ['sometimes', 'integer'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora_inicio' => ['required', 'string'],
            'servicio_id' => ['nullable', 'integer'],
            'servicios_ids' => ['nullable', 'array'],
            'servicios_ids.*' => ['integer'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Datos inválidos para reprogramar cita.', 422, $validator->errors());
        }

        $barberoId = (int) $request->input('barbero_id', $cita->barbero_id);
        $barbero = User::where('id', $barberoId)
            ->where('barberia_id', $cita->barberia_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->first();

        if (!$barbero) {
            return $this->respondNotFound('El barbero seleccionado no pertenece a esta barbería.');
        }

        $serviciosIds = $request->input('servicios_ids', []);
        if (empty($serviciosIds) && $request->filled('servicio_id')) {
            $serviciosIds = [(int) $request->servicio_id];
        }
        if (empty($serviciosIds)) {
            $serviciosIds = $cita->servicios()->pluck('servicios.id')->toArray();
            if (empty($serviciosIds)) {
                $serviciosIds = [$cita->servicio_id];
            }
        }

        $servicios = Servicio::whereIn('id', $serviciosIds)
            ->where('barberia_id', $cita->barberia_id)
            ->where('activo', true)
            ->get();

        if ($servicios->isEmpty()) {
            return $this->respondNotFound('Servicio no disponible.');
        }

        $duracionTotal = max(15, (int) $servicios->sum('duracion_minutos'));
        $fecha = $request->fecha;
        $horaInicio = strlen($request->hora_inicio) === 5 ? $request->hora_inicio . ':00' : $request->hora_inicio;
        $inicioCarbon = Carbon::parse("{$fecha} {$horaInicio}");

        if ($inicioCarbon->isPast()) {
            return $this->respondError('No puedes reprogramar a una fecha u hora pasada.', 422);
        }

        $horaFin = $inicioCarbon->copy()->addMinutes($duracionTotal)->format('H:i:s');

        DB::beginTransaction();
        try {
            $solapada = Cita::where('barbero_id', $barbero->id)
                ->where('fecha', $fecha)
                ->where('id', '!=', $cita->id)
                ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
                ->where(function ($q) use ($horaInicio, $horaFin) {
                    $q->where('hora_inicio', '<', $horaFin)
                      ->where('hora_fin', '>', $horaInicio);
                })
                ->lockForUpdate()
                ->exists();

            if ($solapada) {
                DB::rollBack();
                return $this->respondError('El nuevo horario elegido ya está ocupado.', 409);
            }

            // Liberar posible HorarioDisponible anterior
            HorarioDisponible::where('barbero_id', $cita->barbero_id)
                ->where('fecha', $cita->fecha)
                ->where('hora_inicio', $cita->hora_inicio)
                ->update(['disponible' => true]);

            $cita->update([
                'barbero_id' => $barbero->id,
                'servicio_id' => $servicios->first()->id,
                'fecha' => $fecha,
                'hora_inicio' => $horaInicio,
                'hora_fin' => $horaFin,
                'recordatorio_enviado' => false,
            ]);

            $pivotData = [];
            foreach ($servicios as $sv) {
                $pivotData[$sv->id] = [
                    'precio' => $sv->precio,
                    'duracion_minutos' => $sv->duracion_minutos,
                ];
            }
            $cita->servicios()->sync($pivotData);

            DB::commit();

            return $this->respondOk(
                $cita->fresh(['barbero:id,name,telefono', 'servicio', 'servicios']),
                'Cita modificada y reprogramada exitosamente.'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondError('Error al reprogramar cita: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Consultar detalle de una cita.
     * GET /api/v1/citas/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $cita = Cita::with(['cliente', 'barbero', 'servicio', 'servicios', 'resena'])->findOrFail($id);

        if ($user->rol === 'cliente' && $cita->cliente_id !== $user->id) {
            return $this->respondForbidden('No puedes consultar citas de otros clientes.');
        }

        if ($user->rol === 'admin' && $cita->barbero_id !== $user->id) {
            return $this->respondForbidden('No tienes acceso a esta cita.');
        }

        return $this->respondOk($cita);
    }

    /**
     * Actualizar estado de una cita (Barbero / Superadmin / Dueño).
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

            if (WhatsAppService::getBaseUrl() && WhatsAppService::getApiKey()) {
                WhatsAppService::notificarCancelacionBarbero($cita, $user->name);
            }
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

        if (WhatsAppService::getBaseUrl() && WhatsAppService::getApiKey()) {
            WhatsAppService::notificarCancelacionBarbero($cita, $user->rol === 'cliente' ? 'Cliente' : $user->name);
        }

        return $this->respondOk($cita, 'Cita cancelada exitosamente y horario liberado.');
    }

    /**
     * Notificaciones y avisos sobre citas del cliente autenticado (Actividad 4.3).
     * GET /api/v1/cliente/notificaciones
     */
    public function notificacionesCliente(Request $request): JsonResponse
    {
        $user = $request->user();
        $citas = Cita::where('cliente_id', $user->id)
            ->with(['barbero:id,name', 'servicio:id,nombre', 'servicios'])
            ->latest('updated_at')
            ->limit(25)
            ->get();

        $notificaciones = $citas->map(function ($c) {
            $serviciosTexto = $c->servicios->isNotEmpty()
                ? $c->servicios->pluck('nombre')->implode(' + ')
                : ($c->servicio->nombre ?? 'Servicio');
            $hora = substr($c->hora_inicio, 0, 5);
            $barbero = $c->barbero->name ?? 'tu barbero';

            [$tipo, $titulo, $mensaje] = match ($c->estado) {
                'confirmada', 'pendiente' => [
                    'confirmacion',
                    'Cita Confirmada',
                    "Tu cita de {$serviciosTexto} con {$barbero} está programada para el {$c->fecha} a las {$hora} hrs.",
                ],
                'en_proceso' => [
                    'en_proceso',
                    '¡Es tu turno!',
                    "{$barbero} ya te está atendiendo para {$serviciosTexto}.",
                ],
                'completada' => [
                    'completada',
                    'Servicio Completado',
                    "Gracias por visitarnos el {$c->fecha}. ¡Ya puedes calificar tu experiencia con {$barbero}!",
                ],
                'cancelada' => [
                    'cancelacion',
                    'Cita Cancelada',
                    "La cita de {$serviciosTexto} del {$c->fecha} a las {$hora} hrs fue cancelada y el horario liberado.",
                ],
                default => ['info', 'Actualización de Cita', "Estado actual: {$c->estado}"],
            };

            return [
                'id' => $c->id,
                'cita_id' => $c->id,
                'tipo' => $tipo,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'recordatorio_enviado' => (bool) $c->recordatorio_enviado,
                'fecha' => $c->updated_at?->toIso8601String(),
            ];
        });

        return $this->respondOk($notificaciones, 'Notificaciones cargadas correctamente.');
    }
}
