<?php

namespace App\Http\Controllers\Api;

use App\Models\Barberia;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends BaseApiController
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

    private function serializeUser(User $user): array
    {
        $user->loadMissing('barberia');
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'rol' => $user->rol,
            'activo' => (bool) ($user->activo ?? true),
            'barberia_id' => $user->barberia_id,
            'barberia_nombre' => $user->barberia?->nombre,
            'telefono' => $user->telefono,
            'foto' => $this->formatMediaUrl($user->foto),
            'foto_public_id' => $user->foto_public_id ?? null,
            'descripcion' => $user->descripcion,
        ];
    }

    /**
     * Iniciar sesión general (clientes y personal) emitiendo JWT estándar (HS256 con expiración).
     * POST /api/v1/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        return $this->performLogin($request, null);
    }

    /**
     * Iniciar sesión exclusivo del Área Administrativa (Nivel 1, Nivel 2 y Nivel 3).
     * POST /api/v1/admin/auth/login
     */
    public function adminLogin(Request $request): JsonResponse
    {
        return $this->performLogin($request, ['dueno_software', 'superadmin', 'admin']);
    }

    private function performLogin(Request $request, ?array $allowedRoles): JsonResponse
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

        if (isset($user->activo) && !$user->activo) {
            return $this->respondError('Acceso denegado: Tu cuenta se encuentra desactivada.', 403);
        }

        if ($allowedRoles !== null && !in_array($user->rol, $allowedRoles, true)) {
            return $this->respondForbidden('Acceso denegado: Esta ruta es exclusiva para personal administrativo.');
        }

        // Validar estado de la barbería para usuarios no dueños globales
        if ($user->rol !== 'dueno_software' && $user->barberia_id) {
            $barberia = $user->barberia;
            if (!$barberia || !$barberia->estaActiva()) {
                return $this->respondError('Acceso denegado: La barbería se encuentra suspendida o su suscripción ha vencido.', 403);
            }
        }

        $jwt = JwtService::generate($user);

        return $this->respondOk([
            'token' => $jwt['token'],
            'token_type' => 'Bearer',
            'expires_in' => $jwt['expires_in'],
            'expires_at' => $jwt['expires_at'],
            'user' => $this->serializeUser($user),
        ], 'Inicio de sesión exitoso.');
    }

    /**
     * Registro de nuevo cliente mediante API (emite JWT con expiración).
     * POST /api/v1/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:10', 'confirmed'],
            'telefono' => ['nullable', 'digits:10'],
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
        } else {
            // Si no envía código, vinculamos a la primera barbería activa disponible (flujo SPA público)
            $barberiaDefault = Barberia::where('estado', 'activa')->first();
            $barberiaId = $barberiaDefault?->id;
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'telefono' => $request->telefono,
            'rol' => 'cliente',
            'activo' => true,
            'barberia_id' => $barberiaId,
        ]);

        $jwt = JwtService::generate($user);

        return $this->respondCreated([
            'token' => $jwt['token'],
            'token_type' => 'Bearer',
            'expires_in' => $jwt['expires_in'],
            'expires_at' => $jwt['expires_at'],
            'user' => $this->serializeUser($user),
        ], 'Cuenta de cliente creada exitosamente.');
    }

    /**
     * Inicio de sesión / registro de clientes con Google ID Token (para SPA cliente independiente).
     * POST /api/v1/auth/google
     */
    public function googleLogin(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'credential' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->respondError('Token de Google requerido.', 422, $validator->errors());
        }

        try {
            $res = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(10)
                ->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $request->credential,
                ]);

            if (!$res->successful()) {
                return $this->respondError('Token de Google inválido o expirado.', 401);
            }

            $gData = $res->json();
            $expectedClientId = config('services.google.client_id');
            if ($expectedClientId && ($gData['aud'] ?? '') !== $expectedClientId) {
                return $this->respondError('El token de Google no corresponde a esta aplicación.', 401);
            }

            $email = $gData['email'] ?? null;
            $googleId = $gData['sub'] ?? null;
            if (!$email || !$googleId) {
                return $this->respondError('No se pudo obtener el correo de la cuenta de Google.', 422);
            }

            $user = User::where('google_id', $googleId)->orWhere('email', $email)->first();

            if ($user) {
                if (isset($user->activo) && !$user->activo) {
                    return $this->respondError('Tu cuenta se encuentra desactivada.', 403);
                }
                if (empty($user->google_id)) {
                    $user->google_id = $googleId;
                    $user->save();
                }
            } else {
                $barberiaDefault = Barberia::where('estado', 'activa')->first();
                $user = User::create([
                    'name' => $gData['name'] ?? 'Cliente Google',
                    'email' => $email,
                    'google_id' => $googleId,
                    'foto' => $gData['picture'] ?? null,
                    'password' => Hash::make(Str::random(24)),
                    'rol' => 'cliente',
                    'activo' => true,
                    'barberia_id' => $barberiaDefault?->id,
                ]);
            }

            $jwt = JwtService::generate($user);

            return $this->respondOk([
                'token' => $jwt['token'],
                'token_type' => 'Bearer',
                'expires_in' => $jwt['expires_in'],
                'expires_at' => $jwt['expires_at'],
                'user' => $this->serializeUser($user),
            ], 'Autenticación con Google exitosa.');
        } catch (\Exception $e) {
            return $this->respondError('Error verificando sesión con Google: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Cerrar sesión y revocar token JWT / Sanctum actual.
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $bearer = $request->bearerToken();
        if ($bearer && JwtService::looksLikeJwt($bearer)) {
            JwtService::revoke($bearer);
        }

        $user = $request->user();
        if ($user && method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return $this->respondOk(null, 'Sesión cerrada y token JWT revocado correctamente.');
    }

    /**
     * Obtener datos del usuario autenticado.
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('barberia');
        $jwtPayload = $request->attributes->get('jwt_payload');

        return $this->respondOk([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'rol' => $user->rol,
            'activo' => (bool) ($user->activo ?? true),
            'telefono' => $user->telefono,
            'foto' => $this->formatMediaUrl($user->foto),
            'foto_public_id' => $user->foto_public_id ?? null,
            'descripcion' => $user->descripcion,
            'promedio_calificacion' => $user->promedioCalificacion(),
            'total_resenas' => $user->totalResenas(),
            'token_exp' => $jwtPayload['exp'] ?? null,
            'barberia' => $user->barberia ? [
                'id' => $user->barberia->id,
                'nombre' => $user->barberia->nombre,
                'codigo_invitacion' => $user->barberia->codigo_invitacion,
                'estado' => $user->barberia->estado,
                'fecha_vencimiento' => $user->barberia->fecha_vencimiento?->toDateString(),
                'esta_activa' => $user->barberia->estaActiva(),
                'logo' => $this->formatMediaUrl($user->barberia->logo),
                'telefono' => $user->barberia->telefono,
                'direccion' => $user->barberia->direccion,
                'horarios' => $user->barberia->horarios,
                'redes' => $user->barberia->redes,
            ] : null,
        ]);
    }
}
