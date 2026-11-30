<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard de autenticación JWT para la API REST (con retrocompatibilidad para Sanctum).
 */
class JwtAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        // 1. Autenticación prioritaria por JWT estándar (HS256 con expiración y revocación)
        if ($bearer && JwtService::looksLikeJwt($bearer)) {
            $decoded = JwtService::decode($bearer);
            if (!$decoded['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => $decoded['error'],
                    'error' => $decoded['error'],
                ], 401);
            }

            $user = User::find($decoded['payload']['sub']);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario del token no encontrado.',
                    'error' => 'Usuario del token no encontrado.',
                ], 401);
            }

            if (isset($user->activo) && !$user->activo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tu cuenta se encuentra desactivada. Contacta al administrador.',
                    'error' => 'Cuenta desactivada.',
                ], 403);
            }

            $request->attributes->set('jwt_payload', $decoded['payload']);
            $request->setUserResolver(fn () => $user);
            Auth::setUser($user);
            Auth::guard('sanctum')->setUser($user);

            return $next($request);
        }

        // 2. Retrocompatibilidad con Sanctum (tokens opacos o Sanctum::actingAs en tests)
        $sanctumUser = Auth::guard('sanctum')->user() ?? Auth::user();
        if ($sanctumUser) {
            if (isset($sanctumUser->activo) && !$sanctumUser->activo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tu cuenta se encuentra desactivada.',
                    'error' => 'Cuenta desactivada.',
                ], 403);
            }
            $request->setUserResolver(fn () => $sanctumUser);
            Auth::setUser($sanctumUser);

            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'No autenticado. Se requiere un token JWT Bearer válido.',
            'error' => 'Unauthenticated.',
        ], 401);
    }
}
