<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PerfilController extends BaseApiController
{
    /**
     * Consultar perfil del usuario autenticado.
     * GET /api/v1/perfil
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('barberia');
        return $this->respondOk([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'rol' => $user->rol,
            'foto' => $user->foto ? asset($user->foto) : null,
            'descripcion' => $user->descripcion,
            'barberia_id' => $user->barberia_id,
            'barberia_nombre' => $user->barberia?->nombre,
            'promedio_calificacion' => $user->promedioCalificacion(),
            'total_resenas' => $user->totalResenas(),
        ]);
    }

    /**
     * Actualizar datos del perfil.
     * PUT /api/v1/perfil
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al actualizar perfil.', 422, $validator->errors());
        }

        $validated = $validator->validated();

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            unset($validated['password']);
        }

        $user->fill($validated);
        // Protección explícita contra elevación de privilegios: rol y barberia_id no son modificables desde perfil
        $user->save();

        return $this->respondOk([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'descripcion' => $user->descripcion,
        ], 'Perfil actualizado exitosamente.');
    }
}
