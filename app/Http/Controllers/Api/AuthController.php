<?php

namespace App\Http\Controllers\Api;

use App\Models\Barberia;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends BaseApiController
{
    /**
     * Iniciar sesión en la API mediante token Bearer (Sanctum).
     * POST /api/v1/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Datos de validación inválidos.', 422, $validator->errors());
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->respondError('Las credenciales ingresadas son incorrectas.', 401);
        }

        // Validar estado de la barbería para usuarios no dueños globales
        if ($user->rol !== 'dueno_software' && $user->barberia_id) {
            $barberia = $user->barberia;
            if (!$barberia || !$barberia->estaActiva()) {
                return $this->respondError('Acceso denegado: La barbería se encuentra suspendida o su suscripción ha vencido.', 403);
            }
        }

        $deviceName = $request->input('device_name', 'API Client');
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->respondOk([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'rol' => $user->rol,
                'barberia_id' => $user->barberia_id,
                'barberia_nombre' => $user->barberia?->nombre,
                'telefono' => $user->telefono,
                'foto' => $user->foto,
            ],
        ], 'Inicio de sesión exitoso.');
    }

    /**
     * Registro de nuevo cliente mediante API.
     * POST /api/v1/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'codigo_invitacion' => ['nullable', 'string', 'size:6'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Error de validación al registrar cliente.', 422, $validator->errors());
        }

        $barberiaId = null;
        if ($request->filled('codigo_invitacion')) {
            $codigo = strtoupper(trim($request->codigo_invitacion));
            $barberia = Barberia::where('codigo_invitacion', $codigo)->first();
            if (!$barberia) {
                return $this->respondError("El código de invitación '{$codigo}' no existe.", 404);
            }
            if (!$barberia->estaActiva()) {
                return $this->respondError("La barbería asociada al código está suspendida o vencida.", 403);
            }
            $barberiaId = $barberia->id;
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'telefono' => $request->telefono,
            'rol' => 'cliente',
            'barberia_id' => $barberiaId,
        ]);

        $token = $user->createToken('API Mobile/Web Register')->plainTextToken;

        return $this->respondCreated([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'rol' => $user->rol,
                'barberia_id' => $user->barberia_id,
                'barberia_nombre' => $user->barberia?->nombre,
            ],
        ], 'Cuenta de cliente creada exitosamente.');
    }

    /**
     * Cerrar sesión y revocar token actual.
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return $this->respondOk(null, 'Sesión cerrada y token revocado correctamente.');
    }

    /**
     * Obtener datos del usuario autenticado.
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('barberia');
        return $this->respondOk([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'rol' => $user->rol,
            'telefono' => $user->telefono,
            'foto' => $user->foto ? asset($user->foto) : null,
            'descripcion' => $user->descripcion,
            'promedio_calificacion' => $user->promedioCalificacion(),
            'total_resenas' => $user->totalResenas(),
            'barberia' => $user->barberia ? [
                'id' => $user->barberia->id,
                'nombre' => $user->barberia->nombre,
                'codigo_invitacion' => $user->barberia->codigo_invitacion,
                'estado' => $user->barberia->estado,
                'fecha_vencimiento' => $user->barberia->fecha_vencimiento?->toDateString(),
                'esta_activa' => $user->barberia->estaActiva(),
                'logo' => $user->barberia->logo ? asset($user->barberia->logo) : null,
                'telefono' => $user->barberia->telefono,
                'direccion' => $user->barberia->direccion,
                'horarios' => $user->barberia->horarios,
                'redes' => $user->barberia->redes,
            ] : null,
        ]);
    }
}
