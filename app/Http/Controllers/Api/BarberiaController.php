<?php

namespace App\Http\Controllers\Api;

use App\Models\Barberia;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BarberiaController extends BaseApiController
{
    /**
     * Listar barberías.
     * Dueño de software: todas con estadísticas.
     * Otros roles: solo la barbería a la que pertenece el usuario.
     * GET /api/v1/barberias
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->rol === 'dueno_software') {
            $barberias = Barberia::withCount([
                'users as clientes_count' => fn($q) => $q->where('rol', 'cliente'),
                'users as barberos_count' => fn($q) => $q->whereIn('rol', ['superadmin', 'admin']),
            ])->orderBy('created_at', 'desc')->get();

            return $this->respondOk($barberias);
        }

        if (!$user->barberia_id) {
            return $this->respondError('No tienes una barbería vinculada.', 404);
        }

        $barberia = Barberia::with(['users' => fn($q) => $q->whereIn('rol', ['superadmin', 'admin'])])
            ->findOrFail($user->barberia_id);

        return $this->respondOk($barberia);
    }

    /**
     * Crear nueva barbería (Solo Dueño del Software).
     * POST /api/v1/barberias
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'dueno_software') {
            return $this->respondForbidden('Solo el dueño del software puede dar de alta nuevas barberías.');
        }

        $validator = Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'max:255'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:today'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'superadmin_name' => ['required', 'string', 'max:255'],
            'superadmin_email' => ['required', 'email', 'unique:users,email'],
            'superadmin_password' => ['required', 'string', 'min:6'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al crear barbería.', 422, $validator->errors());
        }

        do {
            $codigo = strtoupper(Str::random(6));
        } while (Barberia::where('codigo_invitacion', $codigo)->exists());

        $barberia = Barberia::create([
            'nombre' => $request->nombre,
            'codigo_invitacion' => $codigo,
            'estado' => 'activa',
            'fecha_vencimiento' => $request->fecha_vencimiento,
            'direccion' => $request->direccion ?? 'Dirección por definir',
            'telefono' => $request->telefono ?? '',
            'horarios' => 'Lunes a Sábado: 10:00 AM - 8:00 PM',
        ]);

        $superadmin = User::create([
            'name' => $request->superadmin_name,
            'email' => $request->superadmin_email,
            'password' => Hash::make($request->superadmin_password),
            'rol' => 'superadmin',
            'barberia_id' => $barberia->id,
        ]);

        return $this->respondCreated([
            'barberia' => $barberia,
            'superadmin' => [
                'id' => $superadmin->id,
                'name' => $superadmin->name,
                'email' => $superadmin->email,
            ],
        ], 'Barbería y administrador registrados exitosamente.');
    }

    /**
     * Consultar detalles de una barbería.
     * GET /api/v1/barberias/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'dueno_software' && $user->barberia_id !== $id) {
            return $this->respondForbidden('No puedes consultar información de otra barbería.');
        }

        $barberia = Barberia::findOrFail($id);
        return $this->respondOk($barberia);
    }

    /**
     * Actualizar información de la barbería.
     * PUT /api/v1/barberias/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $barberia = Barberia::findOrFail($id);

        if ($user->rol === 'dueno_software') {
            $validator = Validator::make($request->all(), [
                'nombre' => ['sometimes', 'string', 'max:255'],
                'fecha_vencimiento' => ['sometimes', 'date'],
                'estado' => ['sometimes', 'in:activa,suspendida'],
                'direccion' => ['nullable', 'string', 'max:255'],
                'telefono' => ['nullable', 'string', 'max:25'],
            ]);
        } elseif ($user->rol === 'superadmin' && $user->barberia_id === $id) {
            $validator = Validator::make($request->all(), [
                'nombre' => ['sometimes', 'string', 'max:255'],
                'direccion' => ['nullable', 'string', 'max:255'],
                'telefono' => ['nullable', 'string', 'max:25'],
                'horarios' => ['nullable', 'string'],
                'redes' => ['nullable', 'string'],
            ]);
        } else {
            return $this->respondForbidden('No tienes permisos para modificar esta barbería.');
        }

        if ($validator->fails()) {
            return $this->respondError('Error de validación al actualizar barbería.', 422, $validator->errors());
        }

        $barberia->update($validator->validated());
        return $this->respondOk($barberia, 'Barbería actualizada correctamente.');
    }

    /**
     * Cambiar estado activo/suspendido (Dueño del software).
     * PATCH /api/v1/barberias/{id}/estado
     */
    public function toggleEstado(Request $request, int $id): JsonResponse
    {
        if ($request->user()->rol !== 'dueno_software') {
            return $this->respondForbidden();
        }

        $barberia = Barberia::findOrFail($id);
        $barberia->estado = $barberia->estado === 'activa' ? 'suspendida' : 'activa';
        $barberia->save();

        return $this->respondOk([
            'id' => $barberia->id,
            'estado' => $barberia->estado,
        ], "El estado de la barbería cambió a {$barberia->estado}.");
    }

    /**
     * Eliminar barbería (Dueño del software).
     * DELETE /api/v1/barberias/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($request->user()->rol !== 'dueno_software') {
            return $this->respondForbidden();
        }

        $barberia = Barberia::findOrFail($id);
        $barberia->delete();

        return $this->respondOk(null, 'Barbería dada de baja lógicamente.');
    }

    /**
     * Vincular cliente mediante código de invitación.
     * POST /api/v1/barberias/vincular
     */
    public function vincular(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->rol !== 'cliente') {
            return $this->respondForbidden('Solo clientes pueden vincularse mediante código.');
        }

        $validator = Validator::make($request->all(), [
            'codigo_invitacion' => ['required', 'string', 'size:6'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('El código de invitación debe tener 6 caracteres.', 422, $validator->errors());
        }

        $codigo = strtoupper(trim($request->codigo_invitacion));
        $barberia = Barberia::where('codigo_invitacion', $codigo)->first();

        if (!$barberia) {
            return $this->respondError("El código de invitación '{$codigo}' no existe.", 404);
        }

        if (!$barberia->estaActiva()) {
            return $this->respondError('No es posible vincularse: la barbería está inactiva o su suscripción expiró.', 403);
        }

        $user->barberia_id = $barberia->id;
        $user->save();

        return $this->respondOk([
            'barberia' => [
                'id' => $barberia->id,
                'nombre' => $barberia->nombre,
                'codigo_invitacion' => $barberia->codigo_invitacion,
            ],
        ], "Te has vinculado con éxito a '{$barberia->nombre}'.");
    }
}
