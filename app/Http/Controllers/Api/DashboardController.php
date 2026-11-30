<?php

namespace App\Http\Controllers\Api;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\ImagenExterna;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Panel de indicadores y resumen general para el Frontend Administrativo (Actividad 4.2).
 */
class DashboardController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!in_array($user->rol, ['dueno_software', 'superadmin', 'admin'], true)) {
            return $this->respondForbidden('Acceso exclusivo para el Área Administrativa.');
        }

        $isGlobal = $user->rol === 'dueno_software';
        $barberiaId = $user->barberia_id;

        $usersQuery = User::query();
        $citasQuery = Cita::query();
        $serviciosQuery = Servicio::query();
        $productosQuery = Producto::query();
        $imagenesQuery = ImagenExterna::query();
        $resenasQuery = Resena::query();

        if (!$isGlobal && $barberiaId) {
            $usersQuery->where('barberia_id', $barberiaId);
        }
        if ($user->rol === 'admin') {
            $citasQuery->where('barbero_id', $user->id);
        }

        $citasCompletadas = (clone $citasQuery)->where('estado', 'completada')->with('servicio')->get();
        $ingresosReales = $citasCompletadas->sum(fn ($c) => (float) ($c->servicio->precio ?? 0));

        $citasActivas = (clone $citasQuery)->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])->with('servicio')->get();
        $ingresosProyectados = $citasActivas->sum(fn ($c) => (float) ($c->servicio->precio ?? 0));

        $citasRecientes = (clone $citasQuery)
            ->with(['cliente:id,name,email,telefono', 'barbero:id,name', 'servicio:id,nombre,precio'])
            ->latest()
            ->limit(8)
            ->get();

        $usuariosRecientes = (clone $usersQuery)
            ->select(['id', 'name', 'email', 'rol', 'activo', 'telefono', 'created_at'])
            ->latest()
            ->limit(6)
            ->get();

        return $this->respondOk([
            'nivel_usuario' => match ($user->rol) {
                'dueno_software' => 'Nivel 1 - Superadministrador',
                'superadmin' => 'Nivel 2 - Administrador',
                'admin' => 'Nivel 3 - Operador (Barbero)',
                default => $user->rol,
            },
            'resumen' => [
                'total_barberias' => $isGlobal ? Barberia::count() : 1,
                'total_usuarios' => (clone $usersQuery)->count(),
                'usuarios_activos' => (clone $usersQuery)->where('activo', true)->count(),
                'total_barberos' => (clone $usersQuery)->whereIn('rol', ['superadmin', 'admin'])->count(),
                'total_clientes' => (clone $usersQuery)->where('rol', 'cliente')->count(),
                'total_servicios' => (clone $serviciosQuery)->count(),
                'total_productos' => (clone $productosQuery)->count(),
                'productos_bajo_stock' => (clone $productosQuery)->where('stock', '<=', 5)->count(),
                'total_citas' => (clone $citasQuery)->count(),
                'citas_pendientes' => (clone $citasQuery)->whereIn('estado', ['pendiente', 'confirmada'])->count(),
                'citas_completadas' => $citasCompletadas->count(),
                'citas_canceladas' => (clone $citasQuery)->where('estado', 'cancelada')->count(),
                'ingresos_reales' => round($ingresosReales, 2),
                'ingresos_proyectados' => round($ingresosProyectados, 2),
                'total_imagenes_externas' => (clone $imagenesQuery)->count(),
                'calificacion_promedio' => round((float) ((clone $resenasQuery)->avg('calificacion') ?? 0), 1),
            ],
            'citas_recientes' => $citasRecientes,
            'usuarios_recientes' => $usuariosRecientes,
        ], 'Indicadores del dashboard cargados correctamente.');
    }
}
