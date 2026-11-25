<?php

namespace App\Http\Controllers\Api;

use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServicioController extends BaseApiController
{
    /**
     * Listar servicios activos de la barbería.
     * GET /api/v1/servicios
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('Debes estar vinculado a una barbería para consultar servicios.', 403);
        }

        $servicios = Servicio::where('activo', true)->get();
        return $this->respondOk($servicios);
    }

    /**
     * Crear un servicio nuevo (Superadmin).
     * POST /api/v1/servicios
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (!$user || ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software')) {
            return $this->respondForbidden('Solo administradores de barbería pueden agregar servicios.');
        }

        $validator = Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['required', 'integer', 'min:10', 'max:240'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al crear servicio.', 422, $validator->errors());
        }

        $servicio = Servicio::create([
            'barberia_id' => $user->barberia_id,
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'precio' => $request->precio,
            'duracion_minutos' => $request->duracion_minutos,
            'activo' => true,
        ]);

        return $this->respondCreated($servicio, 'Servicio creado exitosamente.');
    }

    /**
     * Consultar detalle de un servicio.
     * GET /api/v1/servicios/{id}
     */
    public function show(int $id): JsonResponse
    {
        $servicio = Servicio::findOrFail($id);
        return $this->respondOk($servicio);
    }

    /**
     * Actualizar servicio (Superadmin).
     * PUT /api/v1/servicios/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (!$user || ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software')) {
            return $this->respondForbidden('Solo administradores pueden editar servicios.');
        }

        $servicio = Servicio::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nombre' => ['sometimes', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['sometimes', 'numeric', 'min:0'],
            'duracion_minutos' => ['sometimes', 'integer', 'min:10', 'max:240'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación.', 422, $validator->errors());
        }

        $servicio->update($validator->validated());
        return $this->respondOk($servicio, 'Servicio actualizado correctamente.');
    }

    /**
     * Dar de baja lógica a un servicio.
     * DELETE /api/v1/servicios/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $this->apiUser($request);
        if (!$user || ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software')) {
            return $this->respondForbidden('Solo administradores pueden eliminar servicios.');
        }

        $servicio = Servicio::findOrFail($id);
        $servicio->delete();

        return $this->respondOk(null, 'Servicio dado de baja lógicamente sin romper historial de citas.');
    }
}
