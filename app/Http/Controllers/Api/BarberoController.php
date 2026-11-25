<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class BarberoController extends BaseApiController
{
    /**
     * Listar barberos de la barbería.
     * GET /api/v1/barberos
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('No tienes barbería asignada.', 403);
        }

        $barberiaId = $request->query('barberia_id', $user->barberia_id);

        $barberos = User::where('barberia_id', $barberiaId)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->with(['galeria'])
            ->withCount('resenasRecibidas')
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'email' => $b->email,
                    'telefono' => $b->telefono,
                    'descripcion' => $b->descripcion,
                    'foto' => $b->foto ? asset($b->foto) : null,
                    'promedio_calificacion' => $b->promedioCalificacion(),
                    'total_resenas' => $b->resenas_recibidas_count,
                    'galeria' => $b->galeria->map(fn($g) => [
                        'id' => $g->id,
                        'archivo' => asset($g->archivo),
                        'tipo' => $g->tipo,
                    ]),
                ];
            });

        return $this->respondOk($barberos);
    }

    /**
     * Consultar detalles de un barbero.
     * GET /api/v1/barberos/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $barbero = User::where('id', $id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->with(['galeria', 'resenasRecibidas.cliente'])
            ->first();

        if (!$barbero) {
            return $this->respondNotFound('Barbero no encontrado.');
        }

        if ($user->rol !== 'dueno_software' && $user->barberia_id !== $barbero->barberia_id) {
            return $this->respondForbidden('El barbero pertenece a otra barbería.');
        }

        return $this->respondOk([
            'id' => $barbero->id,
            'name' => $barbero->name,
            'email' => $barbero->email,
            'telefono' => $barbero->telefono,
            'descripcion' => $barbero->descripcion,
            'foto' => $barbero->foto ? asset($barbero->foto) : null,
            'promedio_calificacion' => $barbero->promedioCalificacion(),
            'total_resenas' => $barbero->resenasRecibidas->count(),
            'galeria' => $barbero->galeria,
            'resenas' => $barbero->resenasRecibidas->map(fn($r) => [
                'id' => $r->id,
                'calificacion' => $r->calificacion,
                'comentario' => $r->comentario,
                'cliente_nombre' => $r->cliente?->name ?? 'Cliente',
                'fecha' => $r->created_at->toDateString(),
            ]),
        ]);
    }

    /**
     * Registrar nuevo barbero (Solo Superadmin de la barbería).
     * POST /api/v1/barberos
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'superadmin') {
            return $this->respondForbidden('Solo el superadmin de la barbería puede dar de alta barberos.');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al registrar barbero.', 422, $validator->errors());
        }

        $barbero = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'telefono' => $request->telefono,
            'descripcion' => $request->descripcion ?? 'Especialista en cortes y diseño',
            'rol' => 'admin',
            'barberia_id' => $user->barberia_id,
        ]);

        return $this->respondCreated([
            'id' => $barbero->id,
            'name' => $barbero->name,
            'email' => $barbero->email,
            'rol' => $barbero->rol,
        ], 'Barbero registrado exitosamente.');
    }

    /**
     * Actualizar perfil de barbero.
     * PUT /api/v1/barberos/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $barbero = User::where('id', $id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->firstOrFail();

        // El propio barbero o el superadmin de su barbería pueden editarlo
        $esPropio = $user->id === $barbero->id;
        $esSuSuperadmin = $user->rol === 'superadmin' && $user->barberia_id === $barbero->barberia_id;

        if (!$esPropio && !$esSuSuperadmin && $user->rol !== 'dueno_software') {
            return $this->respondForbidden('No tienes permiso para modificar este perfil de barbero.');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación.', 422, $validator->errors());
        }

        $barbero->update($validator->validated());
        return $this->respondOk($barbero, 'Datos del barbero actualizados correctamente.');
    }

    /**
     * Dar de baja lógica a un barbero.
     * DELETE /api/v1/barberos/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software') {
            return $this->respondForbidden('Solo el superadmin puede dar de baja a un barbero.');
        }

        $barbero = User::where('id', $id)
            ->where('rol', 'admin')
            ->where('barberia_id', $user->barberia_id)
            ->first();

        if (!$barbero) {
            return $this->respondNotFound('Barbero no encontrado en tu establecimiento.');
        }

        $barbero->delete();
        return $this->respondOk(null, 'Barbero dado de baja lógicamente sin afectar historial de citas.');
    }
}
