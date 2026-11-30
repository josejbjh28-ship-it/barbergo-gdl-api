<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TenantAndRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user() ?? ($request->bearerToken() ? Auth::guard('sanctum')->user() : null);

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'No autenticado. Token requerido.', 'error' => 'No autenticado. Token requerido.'], 401);
            }
            return redirect()->route('login')->withErrors(['error' => 'Debes iniciar sesión para continuar.']);
        }

        if (isset($user->activo) && !$user->activo) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Tu cuenta está desactivada.', 'error' => 'Cuenta desactivada.'], 403);
            }
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['error' => 'Tu cuenta se encuentra desactivada.']);
        }

        // Validación de inquilino y suscripción (excepto Dueño del Software)
        if ($user->rol !== 'dueno_software') {
            if ($user->rol === 'cliente' && is_null($user->barberia_id)) {
                if ($request->expectsJson()) {
                    return response()->json(['error' => 'Debes vincular una barbería mediante código antes de acceder a este recurso.'], 403);
                }
                if (!$request->routeIs('cliente.vincular*')) {
                    return redirect()->route('cliente.vincular');
                }
                return $next($request);
            }

            $barberia = $user->barberia;
            if (!$barberia || !$barberia->estaActiva()) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'error' => 'Acceso bloqueado: La barbería se encuentra suspendida o su suscripción ha vencido.'
                    ], 403);
                }
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors([
                    'error' => 'Acceso bloqueado: La barbería se encuentra suspendida o su suscripción ha vencido.'
                ]);
            }
        }

        // Validación estricta de rol
        if (!empty($roles) && !in_array($user->rol, $roles)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Acceso no autorizado: No tienes el rol requerido.'], 403);
            }
            abort(403, 'No tienes permisos para acceder a este módulo.');
        }

        return $next($request);
    }
}
