<?php

namespace App\Http\Controllers\Api;

use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductoController extends BaseApiController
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

    private function serialize(Producto $p): array
    {
        return [
            'id' => $p->id,
            'barberia_id' => $p->barberia_id,
            'nombre' => $p->nombre,
            'descripcion' => $p->descripcion,
            'precio' => (float) $p->precio,
            'stock' => (int) $p->stock,
            'imagen' => $this->formatMediaUrl($p->imagen),
            'imagen_public_id' => $p->imagen_public_id,
            'activo' => (bool) $p->activo,
        ];
    }

    /**
     * Listar productos de la barbería (con búsqueda y paginación opcional).
     * GET /api/v1/productos
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('Debes estar vinculado a una barbería para consultar productos.', 403);
        }

        $query = Producto::where('activo', true);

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
            $paginated->getCollection()->transform(fn ($p) => $this->serialize($p));
            return $this->respondOk($paginated);
        }

        return $this->respondOk($query->get()->map(fn ($p) => $this->serialize($p)));
    }

    /**
     * Crear un producto nuevo (Superadmin / Dueño).
     * POST /api/v1/productos
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software') {
            return $this->respondForbidden('Solo administradores de barbería pueden dar de alta productos.');
        }

        $validator = Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'imagen' => ['nullable', 'string', 'max:500'],
            'imagen_public_id' => ['nullable', 'string', 'max:255'],
            'barberia_id' => ['nullable', 'integer', 'exists:barberias,id'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al crear producto.', 422, $validator->errors());
        }

        $barberiaId = $user->barberia_id ?: ($request->input('barberia_id') ?: \App\Models\Barberia::value('id'));

        $producto = Producto::create([
            'barberia_id' => $barberiaId,
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'precio' => $request->precio,
            'stock' => $request->stock,
            'imagen' => $request->imagen,
            'imagen_public_id' => $request->imagen_public_id,
            'activo' => true,
        ]);

        return $this->respondCreated($this->serialize($producto), 'Producto agregado al catálogo.');
    }

    /**
     * Consultar detalle de un producto.
     * GET /api/v1/productos/{id}
     */
    public function show(int $id): JsonResponse
    {
        $producto = Producto::findOrFail($id);
        return $this->respondOk($this->serialize($producto));
    }

    /**
     * Actualizar producto o inventario (Superadmin / Dueño).
     * PUT /api/v1/productos/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software') {
            return $this->respondForbidden('Solo administradores pueden editar productos.');
        }

        $producto = Producto::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nombre' => ['sometimes', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['sometimes', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'imagen' => ['nullable', 'string', 'max:500'],
            'imagen_public_id' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación.', 422, $validator->errors());
        }

        $producto->update($validator->validated());
        return $this->respondOk($this->serialize($producto), 'Producto e inventario actualizados correctamente.');
    }

    /**
     * Dar de baja lógica a un producto.
     * DELETE /api/v1/productos/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'superadmin' && $user->rol !== 'dueno_software') {
            return $this->respondForbidden('Solo administradores pueden eliminar productos.');
        }

        $producto = Producto::findOrFail($id);
        $producto->delete();

        return $this->respondOk(null, 'Producto dado de baja lógicamente.');
    }
}
