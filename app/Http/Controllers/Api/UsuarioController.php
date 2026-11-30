<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Administración de Usuarios, Roles y Estado Activo/Inactivo (Actividades 4.1 y 4.2).
 * Niveles:
 *  - Nivel 1 (dueno_software): control total sobre todos los usuarios y roles.
 *  - Nivel 2 (superadmin): gestión de usuarios de su propia barbería (admin y cliente).
 *  - Nivel 3 (admin / operador): solo consulta de usuarios de su barbería (sin eliminar ni cambiar roles).
 */
class UsuarioController extends BaseApiController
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

    private function serialize(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'rol' => $u->rol,
            'activo' => (bool) ($u->activo ?? true),
            'telefono' => $u->telefono,
            'descripcion' => $u->descripcion,
            'foto' => $this->formatMediaUrl($u->foto),
            'barberia_id' => $u->barberia_id,
            'barberia_nombre' => $u->barberia?->nombre,
            'created_at' => $u->created_at?->toIso8601String(),
        ];
    }

    /**
     * Listar usuarios con búsqueda por nombre/correo, filtro por rol/activo y paginación.
     * GET /api/v1/usuarios
     */
    public function index(Request $request): JsonResponse
    {
        $auth = $request->user();
        if (!in_array($auth->rol, ['dueno_software', 'superadmin', 'admin'], true)) {
            return $this->respondForbidden('Solo personal administrativo puede consultar usuarios.');
        }

        $query = User::with('barberia:id,nombre')->latest();

        if ($auth->rol !== 'dueno_software') {
            $query->where('barberia_id', $auth->barberia_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('telefono', 'like', "%{$s}%");
            });
        }

        if ($request->filled('rol')) {
            $query->where('rol', $request->rol);
        }

        if ($request->filled('activo') && $request->activo !== '') {
            $query->where('activo', filter_var($request->activo, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(50, max(1, (int) $request->input('per_page', 10)));
        $paginated = $query->paginate($perPage);
        $paginated->getCollection()->transform(fn ($u) => $this->serialize($u));

        return $this->respondOk($paginated, 'Usuarios obtenidos exitosamente.');
    }

    /**
     * Registrar usuario administrativo o cliente con asignación de rol.
     * POST /api/v1/usuarios
     */
    public function store(Request $request): JsonResponse
    {
        $auth = $request->user();
        if (!in_array($auth->rol, ['dueno_software', 'superadmin'], true)) {
            return $this->respondForbidden('Solo Nivel 1 (Dueño) o Nivel 2 (Superadmin) pueden crear usuarios.');
        }

        $rolesPermitidos = $auth->rol === 'dueno_software'
            ? ['dueno_software', 'superadmin', 'admin', 'cliente']
            : ['admin', 'cliente'];

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:10'],
            'rol' => ['required', 'in:' . implode(',', $rolesPermitidos)],
            'telefono' => ['nullable', 'digits:10'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'barberia_id' => ['nullable', 'integer', 'exists:barberias,id'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al crear usuario.', 422, $validator->errors());
        }

        $barberiaId = $auth->rol === 'dueno_software'
            ? ($request->input('barberia_id') ?: $auth->barberia_id)
            : $auth->barberia_id;

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol' => $request->rol,
            'activo' => $request->has('activo') ? (bool) $request->activo : true,
            'telefono' => $request->telefono,
            'descripcion' => $request->descripcion,
            'barberia_id' => $request->rol === 'dueno_software' ? null : $barberiaId,
        ]);

        return $this->respondCreated($this->serialize($user->load('barberia')), 'Usuario creado exitosamente.');
    }

    /**
     * Consultar detalle de usuario.
     * GET /api/v1/usuarios/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $auth = $request->user();
        if (!in_array($auth->rol, ['dueno_software', 'superadmin', 'admin'], true)) {
            return $this->respondForbidden('Acceso denegado.');
        }

        $query = User::with('barberia:id,nombre')->where('id', $id);
        if ($auth->rol !== 'dueno_software') {
            $query->where('barberia_id', $auth->barberia_id);
        }
        $user = $query->firstOrFail();

        return $this->respondOk($this->serialize($user));
    }

    /**
     * Modificar información de un usuario.
     * PUT /api/v1/usuarios/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $auth = $request->user();
        if (!in_array($auth->rol, ['dueno_software', 'superadmin'], true)) {
            return $this->respondForbidden('No tienes permisos para modificar usuarios.');
        }

        $query = User::where('id', $id);
        if ($auth->rol !== 'dueno_software') {
            $query->where('barberia_id', $auth->barberia_id);
        }
        $user = $query->firstOrFail();

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'telefono' => ['nullable', 'digits:10'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:6', 'max:10'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al actualizar usuario.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return $this->respondOk($this->serialize($user->load('barberia')), 'Usuario actualizado exitosamente.');
    }

    /**
     * Asignar o cambiar el rol / nivel de autorización de un usuario.
     * PATCH /api/v1/usuarios/{id}/rol
     */
    public function asignarRol(Request $request, int $id): JsonResponse
    {
        $auth = $request->user();
        if (!in_array($auth->rol, ['dueno_software', 'superadmin'], true)) {
            return $this->respondForbidden('Solo Nivel 1 o Nivel 2 pueden asignar roles.');
        }

        $query = User::where('id', $id);
        if ($auth->rol !== 'dueno_software') {
            $query->where('barberia_id', $auth->barberia_id);
        }
        $user = $query->firstOrFail();

        if ($user->id === $auth->id) {
            return $this->respondError('No puedes cambiar tu propio rol.', 409);
        }

        $rolesPermitidos = $auth->rol === 'dueno_software'
            ? ['dueno_software', 'superadmin', 'admin', 'cliente']
            : ['admin', 'cliente'];

        $validator = Validator::make($request->all(), [
            'rol' => ['required', 'in:' . implode(',', $rolesPermitidos)],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Rol no permitido para tu nivel de autorización.', 422, $validator->errors());
        }

        $user->rol = $request->rol;
        $user->save();

        return $this->respondOk($this->serialize($user->load('barberia')), "Rol actualizado a '{$user->rol}'.");
    }

    /**
     * Activar o desactivar la cuenta de un usuario.
     * PATCH /api/v1/usuarios/{id}/activo
     */
    public function toggleActivo(Request $request, int $id): JsonResponse
    {
        $auth = $request->user();
        if (!in_array($auth->rol, ['dueno_software', 'superadmin'], true)) {
            return $this->respondForbidden('Solo Nivel 1 o Nivel 2 pueden activar o desactivar cuentas.');
        }

        $query = User::where('id', $id);
        if ($auth->rol !== 'dueno_software') {
            $query->where('barberia_id', $auth->barberia_id);
        }
        $user = $query->firstOrFail();

        if ($user->id === $auth->id) {
            return $this->respondError('No puedes desactivar tu propia cuenta.', 409);
        }

        $user->activo = $request->has('activo')
            ? filter_var($request->activo, FILTER_VALIDATE_BOOLEAN)
            : !((bool) ($user->activo ?? true));
        $user->save();

        $estadoTxt = $user->activo ? 'activada' : 'desactivada';
        return $this->respondOk($this->serialize($user->load('barberia')), "Cuenta {$estadoTxt} correctamente.");
    }

    /**
     * Baja lógica (Soft Delete) de un usuario.
     * DELETE /api/v1/usuarios/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $auth = $request->user();
        if (!in_array($auth->rol, ['dueno_software', 'superadmin'], true)) {
            return $this->respondForbidden('Solo Nivel 1 o Nivel 2 pueden eliminar usuarios.');
        }

        $query = User::where('id', $id);
        if ($auth->rol !== 'dueno_software') {
            $query->where('barberia_id', $auth->barberia_id);
        }
        $user = $query->firstOrFail();

        if ($user->id === $auth->id) {
            return $this->respondError('No puedes eliminar tu propia cuenta.', 409);
        }

        $user->delete();

        return $this->respondOk(null, 'Usuario eliminado correctamente.');
    }
}
