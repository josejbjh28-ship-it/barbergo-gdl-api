<?php

namespace App\Http\Controllers\Api;

use App\Models\Barberia;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints públicos de consulta (sin autenticación) para el Frontend Cliente (Actividad 4.3).
 */
class PublicCatalogController extends BaseApiController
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

    private function resolveBarberia(Request $request): ?Barberia
    {
        if ($request->filled('codigo')) {
            return Barberia::where('codigo_invitacion', strtoupper(trim($request->codigo)))
                ->where('estado', 'activa')
                ->first();
        }
        if ($request->filled('barberia_id')) {
            return Barberia::where('id', (int) $request->barberia_id)
                ->where('estado', 'activa')
                ->first();
        }
        return Barberia::where('estado', 'activa')->orderBy('id')->first();
    }

    /**
     * Información pública de la barbería (Inicio y Contacto).
     * GET /api/v1/public/barberia
     */
    public function barberia(Request $request): JsonResponse
    {
        $barberia = $this->resolveBarberia($request);
        if (!$barberia) {
            return $this->respondNotFound('No hay barberías activas disponibles.');
        }

        return $this->respondOk([
            'id' => $barberia->id,
            'nombre' => $barberia->nombre,
            'codigo_invitacion' => $barberia->codigo_invitacion,
            'logo' => $this->formatMediaUrl($barberia->logo),
            'direccion' => $barberia->direccion ?: 'Guadalajara, Jalisco, México',
            'telefono' => $barberia->telefono,
            'horarios' => $barberia->horarios ?: 'Lunes a Sábado 10:00 a 20:00 hrs',
            'redes' => $barberia->redes ?: '@BarberGoGDL',
            'google_client_id' => config('services.google.client_id') ?: null,
            'promociones' => [
                [
                    'titulo' => 'Combo Corte + Barba',
                    'descripcion' => 'Ahorra reservando tu corte urbano junto con perfilado de barba con toalla caliente.',
                    'etiqueta' => 'Más Popular',
                ],
                [
                    'titulo' => 'Recordatorio Automático WhatsApp',
                    'descripcion' => 'Recibe confirmación inmediata y aviso 30 minutos antes de tu cita.',
                    'etiqueta' => 'Incluido Gratis',
                ],
            ],
        ]);
    }

    /**
     * Catálogo público de servicios activos.
     * GET /api/v1/public/servicios
     */
    public function servicios(Request $request): JsonResponse
    {
        $barberia = $this->resolveBarberia($request);
        if (!$barberia) {
            return $this->respondOk([]);
        }

        $query = Servicio::withoutGlobalScopes()
            ->where('barberia_id', $barberia->id)
            ->where('activo', true)
            ->whereNull('deleted_at');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('nombre', 'like', "%{$s}%")
                  ->orWhere('descripcion', 'like', "%{$s}%");
            });
        }

        $servicios = $query->orderBy('id')->get()->map(fn ($s) => [
            'id' => $s->id,
            'barberia_id' => $s->barberia_id,
            'nombre' => $s->nombre,
            'descripcion' => $s->descripcion,
            'precio' => (float) $s->precio,
            'duracion_minutos' => (int) $s->duracion_minutos,
            'imagen' => $s->imagen
                ? $this->formatMediaUrl($s->imagen)
                : asset('images/barbergo/servicios/corte-cabello.jpg'),
        ]);

        return $this->respondOk($servicios);
    }

    /**
     * Directorio público de barberos con foto, especialidad, calificación y portafolio.
     * GET /api/v1/public/barberos
     */
    public function barberos(Request $request): JsonResponse
    {
        $barberia = $this->resolveBarberia($request);
        if (!$barberia) {
            return $this->respondOk([]);
        }

        $barberos = User::where('barberia_id', $barberia->id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->where('activo', true)
            ->with(['galeria', 'resenasRecibidas'])
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'rol' => $b->rol,
                'especialidad' => $b->rol === 'superadmin' ? 'Master Barber' : 'Barbero Profesional',
                'descripcion' => $b->descripcion ?? 'Especialista en cortes modernos, fade y diseño de barba.',
                'foto' => $this->formatMediaUrl($b->foto),
                'promedio_calificacion' => $b->promedioCalificacion(),
                'total_resenas' => $b->totalResenas(),
                'galeria' => $b->galeria->map(fn ($g) => [
                    'id' => $g->id,
                    'tipo' => $g->tipo,
                    'url' => $this->formatMediaUrl($g->archivo),
                ])->values(),
            ]);

        return $this->respondOk($barberos);
    }

    /**
     * Catálogo público de productos disponibles.
     * GET /api/v1/public/productos
     */
    public function productos(Request $request): JsonResponse
    {
        $barberia = $this->resolveBarberia($request);
        if (!$barberia) {
            return $this->respondOk([]);
        }

        $productos = Producto::withoutGlobalScopes()
            ->where('barberia_id', $barberia->id)
            ->where('activo', true)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'descripcion' => $p->descripcion,
                'precio' => (float) $p->precio,
                'stock' => (int) $p->stock,
                'imagen' => $this->formatMediaUrl($p->imagen),
            ]);

        return $this->respondOk($productos);
    }
}
