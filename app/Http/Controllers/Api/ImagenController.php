<?php

namespace App\Http\Controllers\Api;

use App\Models\GaleriaBarbero;
use App\Models\ImagenExterna;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ImagenController extends BaseApiController
{
    /**
     * Listar imágenes almacenadas en la API externa (Cloudinary).
     * GET /api/v1/imagenes
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = ImagenExterna::with('usuario:id,name,email,rol')->latest();

        // Clientes solo pueden consultar sus propias imágenes
        if ($user->rol === 'cliente') {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('entidad_tipo')) {
            $query->where('entidad_tipo', $request->entidad_tipo);
        }

        if ($request->filled('entidad_id')) {
            $query->where('entidad_id', (int) $request->entidad_id);
        }

        if ($request->filled('per_page')) {
            $perPage = min(50, max(1, (int) $request->per_page));
            return $this->respondOk($query->paginate($perPage), 'Imágenes externas listadas.');
        }

        return $this->respondOk($query->get(), 'Imágenes externas listadas.');
    }

    /**
     * Subir imagen a Cloudinary, guardar URL + public_id en BD y opcionalmente asociarla a una entidad.
     * POST /api/v1/imagenes
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'imagen' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
            'entidad_tipo' => ['nullable', 'in:perfil,servicio,producto,galeria,logo,general'],
            'entidad_id' => ['nullable', 'integer'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Archivo de imagen inválido.', 422, $validator->errors());
        }

        $entidadTipo = $request->input('entidad_tipo', 'general');
        $entidadId = $request->filled('entidad_id') ? (int) $request->input('entidad_id') : null;

        // Clientes solo pueden subir su propia foto de perfil o imágenes generales propias
        if ($user->rol === 'cliente' && !in_array($entidadTipo, ['perfil', 'general'], true)) {
            return $this->respondForbidden('Los clientes solo pueden subir su propia fotografía de perfil.');
        }

        $upload = CloudinaryService::upload($request->file('imagen'), $entidadTipo);
        if (!$upload['success']) {
            return $this->respondError($upload['message'], 502);
        }

        $registro = ImagenExterna::create([
            'barberia_id' => $user->barberia_id,
            'user_id' => $user->id,
            'entidad_tipo' => $entidadTipo,
            'entidad_id' => $entidadTipo === 'perfil' ? ($entidadId ?: $user->id) : $entidadId,
            'url' => $upload['url'],
            'public_id' => $upload['public_id'],
            'proveedor' => $upload['proveedor'],
            'formato' => $upload['formato'],
            'bytes' => $upload['bytes'],
        ]);

        $this->asociarEntidad($user, $entidadTipo, $registro->entidad_id, $upload['url'], $upload['public_id']);

        return $this->respondCreated($registro, 'Imagen subida exitosamente a Cloudinary.');
    }

    /**
     * Consultar detalle de una imagen externa por ID.
     * GET /api/v1/imagenes/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $imagen = ImagenExterna::findOrFail($id);

        if ($user->rol === 'cliente' && $imagen->user_id !== $user->id) {
            return $this->respondForbidden('No tienes permiso para ver esta imagen.');
        }

        return $this->respondOk($imagen);
    }

    /**
     * Reemplazar una imagen existente en Cloudinary (elimina la anterior por public_id y sube la nueva).
     * POST /api/v1/imagenes/{id}/reemplazar
     */
    public function replace(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $imagen = ImagenExterna::findOrFail($id);

        if ($user->rol === 'cliente' && $imagen->user_id !== $user->id) {
            return $this->respondForbidden('No tienes permiso para modificar esta imagen.');
        }

        $validator = Validator::make($request->all(), [
            'imagen' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Archivo de imagen inválido.', 422, $validator->errors());
        }

        $upload = CloudinaryService::upload($request->file('imagen'), $imagen->entidad_tipo ?: 'general');
        if (!$upload['success']) {
            return $this->respondError($upload['message'], 502);
        }

        // Eliminar la anterior en Cloudinary
        if ($imagen->public_id) {
            CloudinaryService::destroy($imagen->public_id);
        }

        $imagen->update([
            'url' => $upload['url'],
            'public_id' => $upload['public_id'],
            'formato' => $upload['formato'],
            'bytes' => $upload['bytes'],
        ]);

        $this->asociarEntidad($user, $imagen->entidad_tipo, $imagen->entidad_id, $upload['url'], $upload['public_id']);

        return $this->respondOk($imagen, 'Imagen reemplazada en Cloudinary exitosamente.');
    }

    /**
     * Eliminar imagen del almacenamiento externo (Cloudinary) y de la base de datos.
     * DELETE /api/v1/imagenes/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $imagen = ImagenExterna::findOrFail($id);

        if ($user->rol === 'cliente' && $imagen->user_id !== $user->id) {
            return $this->respondForbidden('No tienes permiso para eliminar esta imagen.');
        }

        $destroyRes = CloudinaryService::destroy($imagen->public_id);

        // Desasociar si correspondía a una entidad
        $this->limpiarReferenciaEntidad($imagen);
        $imagen->delete();

        return $this->respondOk([
            'deleted_id' => $id,
            'public_id' => $imagen->public_id,
            'cloudinary_result' => $destroyRes['result'] ?? ($destroyRes['success'] ? 'ok' : 'warning'),
        ], 'Imagen eliminada del almacenamiento externo y de la base de datos.');
    }

    private function asociarEntidad(User $user, string $tipo, ?int $entidadId, string $url, string $publicId): void
    {
        if ($tipo === 'perfil') {
            $target = ($user->rol === 'cliente' || !$entidadId) ? $user : User::find($entidadId);
            if ($target) {
                if (!empty($target->foto_public_id) && $target->foto_public_id !== $publicId) {
                    CloudinaryService::destroy($target->foto_public_id);
                }
                $target->foto = $url;
                $target->foto_public_id = $publicId;
                $target->save();
            }
        } elseif ($tipo === 'servicio' && $entidadId) {
            $servicio = Servicio::find($entidadId);
            if ($servicio) {
                if (!empty($servicio->imagen_public_id) && $servicio->imagen_public_id !== $publicId) {
                    CloudinaryService::destroy($servicio->imagen_public_id);
                }
                $servicio->update(['imagen' => $url, 'imagen_public_id' => $publicId]);
            }
        } elseif ($tipo === 'producto' && $entidadId) {
            $producto = Producto::find($entidadId);
            if ($producto) {
                if (!empty($producto->imagen_public_id) && $producto->imagen_public_id !== $publicId) {
                    CloudinaryService::destroy($producto->imagen_public_id);
                }
                $producto->update(['imagen' => $url, 'imagen_public_id' => $publicId]);
            }
        } elseif ($tipo === 'galeria') {
            GaleriaBarbero::create([
                'barbero_id' => $entidadId ?: $user->id,
                'archivo' => $url,
                'public_id' => $publicId,
                'tipo' => 'imagen',
            ]);
        }
    }

    private function limpiarReferenciaEntidad(ImagenExterna $imagen): void
    {
        if ($imagen->entidad_tipo === 'perfil' && $imagen->entidad_id) {
            User::where('id', $imagen->entidad_id)
                ->where('foto_public_id', $imagen->public_id)
                ->update(['foto' => null, 'foto_public_id' => null]);
        } elseif ($imagen->entidad_tipo === 'servicio' && $imagen->entidad_id) {
            Servicio::where('id', $imagen->entidad_id)
                ->where('imagen_public_id', $imagen->public_id)
                ->update(['imagen' => null, 'imagen_public_id' => null]);
        } elseif ($imagen->entidad_tipo === 'producto' && $imagen->entidad_id) {
            Producto::where('id', $imagen->entidad_id)
                ->where('imagen_public_id', $imagen->public_id)
                ->update(['imagen' => null, 'imagen_public_id' => null]);
        } elseif ($imagen->entidad_tipo === 'galeria') {
            GaleriaBarbero::where('public_id', $imagen->public_id)->delete();
        }
    }
}
