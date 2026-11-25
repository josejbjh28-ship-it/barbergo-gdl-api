<?php

namespace App\Http\Controllers\Api;

use App\Models\Barberia;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SuscripcionController extends BaseApiController
{
    /**
     * Consultar estado de la suscripción de la barbería.
     * GET /api/v1/suscripciones
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->rol === 'dueno_software') {
            $suscripciones = Barberia::all()->map(function ($b) {
                $diasRestantes = $b->fecha_vencimiento ? (int)now()->startOfDay()->diffInDays($b->fecha_vencimiento, false) : 0;
                return [
                    'barberia_id' => $b->id,
                    'barberia_nombre' => $b->nombre,
                    'estado' => $b->estado,
                    'fecha_vencimiento' => $b->fecha_vencimiento?->toDateString(),
                    'dias_restantes' => $diasRestantes,
                    'activa' => $b->estaActiva(),
                ];
            });

            return $this->respondOk($suscripciones);
        }

        if (!$user->barberia_id) {
            return $this->respondError('No tienes barbería asignada.', 404);
        }

        $barberia = Barberia::findOrFail($user->barberia_id);
        $diasRestantes = $barberia->fecha_vencimiento ? (int)now()->startOfDay()->diffInDays($barberia->fecha_vencimiento, false) : 0;

        return $this->respondOk([
            'barberia_id' => $barberia->id,
            'barberia_nombre' => $barberia->nombre,
            'estado' => $barberia->estado,
            'fecha_vencimiento' => $barberia->fecha_vencimiento?->toDateString(),
            'dias_restantes' => max(0, $diasRestantes),
            'vencida' => $diasRestantes < 0,
            'activa' => $barberia->estaActiva(),
        ]);
    }

    /**
     * Extender o modificar fecha de vencimiento de una barbería (Dueño del Software).
     * PUT /api/v1/suscripciones/{barberia_id}
     */
    public function update(Request $request, int $barberiaId): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'dueno_software') {
            return $this->respondForbidden('Solo el dueño del software puede gestionar suscripciones.');
        }

        $validator = Validator::make($request->all(), [
            'fecha_vencimiento' => ['required', 'date'],
            'estado' => ['sometimes', 'in:activa,suspendida'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación en suscripción.', 422, $validator->errors());
        }

        $barberia = Barberia::findOrFail($barberiaId);
        $barberia->fecha_vencimiento = $request->fecha_vencimiento;
        if ($request->filled('estado')) {
            $barberia->estado = $request->estado;
        }
        $barberia->save();

        return $this->respondOk([
            'barberia_id' => $barberia->id,
            'estado' => $barberia->estado,
            'fecha_vencimiento' => $barberia->fecha_vencimiento->toDateString(),
            'activa' => $barberia->estaActiva(),
        ], 'Suscripción de barbería actualizada exitosamente.');
    }
}
