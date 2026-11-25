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
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->withErrors(['error' => 'Debes iniciar sesión para continuar.']);
        }

        // Validación de inquilino y suscripción (excepto Dueño del Software)
        if ($user->rol !== 'dueno_software') {
            if ($user->rol === 'cliente' && is_null($user->barberia_id)) {
                if (!$request->routeIs('cliente.vincular*')) {
                    return redirect()->route('cliente.vincular');
                }
                return $next($request);
            }

            $barberia = $user->barberia;
            if (!$barberia || !$barberia->estaActiva()) {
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
            abort(403, 'No tienes permisos para acceder a este módulo.');
        }

        return $next($request);
    }
}
