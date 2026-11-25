<?php

namespace App\Http\Controllers\Api;

use App\Models\Cita;
use App\Models\Resena;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ResenaController extends BaseApiController
{
    /**
     * Listar reseñas (filtrable por barbero_id).
     * GET /api/v1/resenas
     */
    public function index(Request $request): JsonResponse
    {
        $query = Resena::with(['cliente:id,name,foto', 'barbero:id,name,foto'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('barbero_id')) {
            $query->where('barbero_id', $request->barbero_id);
        }

        $resenas = $query->paginate($request->input('per_page', 20));
        return $this->respondOk($resenas);
    }

    /**
     * Publicar reseña y calificación de una cita completada (Cliente).
     * POST /api/v1/resenas
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'cliente') {
            return $this->respondForbidden('Solo clientes pueden emitir reseñas de servicio.');
        }

        $validator = Validator::make($request->all(), [
            'cita_id' => ['required', 'integer'],
            'calificacion' => ['required', 'integer', 'min:1', 'max:5'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación en la reseña.', 422, $validator->errors());
        }

        $cita = Cita::where('id', $request->cita_id)
            ->where('cliente_id', $user->id)
            ->first();

        if (!$cita) {
            return $this->respondNotFound('Cita no encontrada o no te pertenece.');
        }

        if ($cita->estado !== 'completada') {
            return $this->respondError('Solo puedes calificar citas que hayan sido marcadas como completadas.', 409);
        }

        if ($cita->resena()->exists()) {
            return $this->respondError('Esta cita ya cuenta con una reseña registrada.', 409);
        }

        $resena = Resena::create([
            'barberia_id' => $cita->barberia_id,
            'cita_id' => $cita->id,
            'cliente_id' => $user->id,
            'barbero_id' => $cita->barbero_id,
            'calificacion' => $request->calificacion,
            'comentario' => $request->comentario,
        ]);

        return $this->respondCreated($resena->load(['cliente:id,name', 'barbero:id,name']), '¡Reseña registrada con éxito!');
    }
}
