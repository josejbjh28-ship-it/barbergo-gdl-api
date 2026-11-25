<?php

namespace App\Http\Controllers\Api;

use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductoController extends BaseApiController
{
    /**
     * Listar productos de la barbería.
     * GET /api/v1/productos
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->barberia_id && $user->rol !== 'dueno_software') {
            return $this->respondError('Debes estar vinculado a una barbería para consultar productos.', 403);
        }

        $productos = Producto::where('activo', true)->get()->map(function ($p) {
            return [
                'id' => $p->id,
                'barberia_id' => $p->barberia_id,
                'nombre' => $p->nombre,
                'descripcion' => $p->descripcion,
                'precio' => (float)$p->precio,
                'stock' => (int)$p->stock,
                'imagen' => $p->imagen ? asset($p->imagen) : null,
                'activo' => $p->activo,
            ];
        });

        return $this->respondOk($productos);
    }

    /**
     * Crear un producto nuevo (Superadmin).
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
            'imagen' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al crear producto.', 422, $validator->errors());
        }

        $producto = Producto::create([
            'barberia_id' => $user->barberia_id,
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'precio' => $request->precio,
            'stock' => $request->stock,
            'imagen' => $request->imagen,
            'activo' => true,
        ]);

        return $this->respondCreated($producto, 'Producto agregado al catálogo.');
    }

    /**
     * Consultar detalle de un producto.
     * GET /api/v1/productos/{id}
     */
    public function show(int $id): JsonResponse
    {
        $producto = Producto::findOrFail($id);
        return $this->respondOk([
            'id' => $producto->id,
            'barberia_id' => $producto->barberia_id,
            'nombre' => $producto->nombre,
            'descripcion' => $producto->descripcion,
            'precio' => (float)$producto->precio,
            'stock' => (int)$producto->stock,
            'imagen' => $producto->imagen ? asset($producto->imagen) : null,
            'activo' => $producto->activo,
        ]);
    }

    /**
     * Actualizar producto o inventario (Superadmin).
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
            'activo' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación.', 422, $validator->errors());
        }

        $producto->update($validator->validated());
        return $this->respondOk($producto, 'Producto e inventario actualizados correctamente.');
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
