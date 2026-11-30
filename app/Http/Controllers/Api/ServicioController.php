<?php

namespace App\Http\Controllers\Api;

use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServicioController extends BaseApiController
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

    private function serialize(Servicio $s): array
    {
        return [
            'id' => $s->id,
            'barberia_id' => $s->barberia_id,
            'nombre' => $s->nombre,
            'descripcion' => $s->descripcion,
            'precio' => number_format((float) $s->precio, 2, '.', ''),
            'duracion_minutos' => (int) $s->duracion_minutos,
            'imagen' => $s->imagen ? $this->formatMediaUrl($s->imagen) : asset('images/barbergo/servicios/corte-cabello.jpg'),
            'imagen_public_id' => $s->imagen_public_id,
            'activo' => (bool) $s->activo,
        ];
    }

    /**
     * Listar servicios activos de la barbería (soporta búsqueda y paginación opcional).
     * GET /api/v1/servicios
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('Debes estar vinculado a una barbería para consultar servicios.', 403);
        }

        $query = Servicio::query();
        if (!$request->boolean('incluir_inactivos')) {
            $query->where('activo', true);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('nombre', 'like', "%{$s}%")
                  ->orWhere('descripcion', 'like', "%{$s}%");
            });
        }

        if ($request->filled('per_page')) {
            $perPage = min(50, max(1, (int) $request->per_page));
            $paginated = $query->orderBy('id', 'desc')->paginate($perPage);
            $paginated->getCollection()->transform(fn ($s) => $this->serialize($s));
            return $this->respondOk($paginated);
        }

        return $this->respondOk($query->get()->map(fn ($s) => $this->serialize($s)));
    }

    /**
     * Crear un servicio nuevo (Superadmin / Dueño).
     * POST /api/v1/servicios
     */
    public function store(Request $request): JsonResponse
    {
        $user = $this->apiUser($request);
        if (!$user || ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software')) {
            return $this->respondForbidden('Solo administradores de barbería pueden agregar servicios.');
        }

        $validator = Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['required', 'integer', 'min:10', 'max:240'],
            'imagen' => ['nullable', 'string', 'max:500'],
            'imagen_public_id' => ['nullable', 'string', 'max:255'],
            'barberia_id' => ['nullable', 'integer', 'exists:barberias,id'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al crear servicio.', 422, $validator->errors());
        }

        $barberiaId = $user->barberia_id ?: ($request->input('barberia_id') ?: \App\Models\Barberia::value('id'));

        $servicio = Servicio::create([
            'barberia_id' => $barberiaId,
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'precio' => $request->precio,
            'duracion_minutos' => $request->duracion_minutos,
            'imagen' => $request->imagen,
            'imagen_public_id' => $request->imagen_public_id,
            'activo' => true,
        ]);

        return $this->respondCreated($this->serialize($servicio), 'Servicio creado exitosamente.');
    }

    /**
     * Consultar detalle de un servicio.
     * GET /api/v1/servicios/{id}
     */
    public function show(int $id): JsonResponse
    {
        $servicio = Servicio::findOrFail($id);
        return $this->respondOk($this->serialize($servicio));
    }

    /**
     * Actualizar servicio (Superadmin / Dueño).
     * PUT /api/v1/servicios/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $this->apiUser($request);
        if (!$user || ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software')) {
            return $this->respondForbidden('Solo administradores pueden editar servicios.');
        }

        $servicio = Servicio::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nombre' => ['sometimes', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['sometimes', 'numeric', 'min:0'],
            'duracion_minutos' => ['sometimes', 'integer', 'min:10', 'max:240'],
            'imagen' => ['nullable', 'string', 'max:500'],
            'imagen_public_id' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación.', 422, $validator->errors());
        }

        $servicio->update($validator->validated());
        return $this->respondOk($this->serialize($servicio), 'Servicio actualizado correctamente.');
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
