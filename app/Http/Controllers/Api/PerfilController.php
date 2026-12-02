<?php

namespace App\Http\Controllers\Api;

use App\Models\ImagenExterna;
use App\Services\CloudinaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PerfilController extends BaseApiController
{
    private function formatMediaUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : asset($path);
    }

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
            'activo' => (bool) ($user->activo ?? true),
            'foto' => $this->formatMediaUrl($user->foto),
            'foto_public_id' => $user->foto_public_id,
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
            'telefono' => ['nullable', 'digits:10'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:6', 'max:10', 'confirmed'],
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
            'foto' => $this->formatMediaUrl($user->foto),
            'descripcion' => $user->descripcion,
        ], 'Perfil actualizado exitosamente.');
    }

    /**
     * Actualizar fotografía de perfil usando API externa (Cloudinary).
     * POST /api/v1/perfil/foto
     */
    public function updateFoto(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Imagen de perfil inválida.', 422, $validator->errors());
        }

        $upload = CloudinaryService::upload($request->file('foto'), 'perfiles');
        if (!$upload['success']) {
            return $this->respondError($upload['message'], 502);
        }

        if (!empty($user->foto_public_id)) {
            CloudinaryService::destroy($user->foto_public_id);
        }

        $user->foto = $upload['url'];
        $user->foto_public_id = $upload['public_id'];
        $user->save();

        ImagenExterna::create([
            'barberia_id' => $user->barberia_id,
            'user_id' => $user->id,
            'entidad_tipo' => 'perfil',
            'entidad_id' => $user->id,
            'url' => $upload['url'],
            'public_id' => $upload['public_id'],
            'proveedor' => $upload['proveedor'],
            'formato' => $upload['formato'],
            'bytes' => $upload['bytes'],
        ]);

        return $this->respondOk([
            'foto' => $user->foto,
            'foto_public_id' => $user->foto_public_id,
        ], 'Fotografía de perfil actualizada exitosamente en Cloudinary.');
    }
}
