<?php

namespace App\Http\Controllers;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperadminController extends Controller
{
    public function dashboard()
    {
        $barberiaId = Auth::user()->barberia_id;
        $barberia = Barberia::findOrFail($barberiaId);

        $barberos = User::where('barberia_id', $barberiaId)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->withCount('resenasRecibidas')
            ->get();

        $clientesCount = User::where('barberia_id', $barberiaId)->where('rol', 'cliente')->count();

        // Métricas reales de citas
        $citasQuery = Cita::where('barberia_id', $barberiaId);
        $citasHoy = (clone $citasQuery)->whereDate('fecha', now()->toDateString())->count();
        $citasPendientes = (clone $citasQuery)->where('estado', 'pendiente')->count();
        $citasConfirmadas = (clone $citasQuery)->where('estado', 'confirmada')->count();
        $citasEnProceso = (clone $citasQuery)->where('estado', 'en_proceso')->count();
        $citasCompletadas = (clone $citasQuery)->where('estado', 'completada')->count();
        $citasCanceladas = (clone $citasQuery)->where('estado', 'cancelada')->count();

        // Ingresos reales cobrados (citas completadas)
        $ingresosRegistrados = (float) Cita::where('citas.barberia_id', $barberiaId)
            ->where('citas.estado', 'completada')
            ->join('servicios', 'citas.servicio_id', '=', 'servicios.id')
            ->sum('servicios.precio');

        // Ingresos proyectados estimados (citas pendientes, confirmadas o en proceso)
        $ingresosEstimados = (float) Cita::where('citas.barberia_id', $barberiaId)
            ->whereIn('citas.estado', ['pendiente', 'confirmada', 'en_proceso'])
            ->join('servicios', 'citas.servicio_id', '=', 'servicios.id')
            ->sum('servicios.precio');

        // Servicios más solicitados con conteo real
        $serviciosMasSolicitados = Servicio::where('barberia_id', $barberiaId)
            ->withCount('citas')
            ->orderBy('citas_count', 'desc')
            ->take(5)
            ->get();

        // Productos con bajo stock (<= 5 unidades)
        $productosBajoStock = Producto::where('barberia_id', $barberiaId)
            ->where('stock', '<=', 5)
            ->get();

        // Próximas citas en agenda
        $proximasCitas = Cita::where('barberia_id', $barberiaId)
            ->where('fecha', '>=', now()->toDateString())
            ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
            ->with(['cliente', 'barbero', 'servicio'])
            ->orderBy('fecha', 'asc')
            ->orderBy('hora_inicio', 'asc')
            ->take(8)
            ->get();

        // Calificación promedio general
        $califAvg = Resena::where('barberia_id', $barberiaId)->avg('calificacion');
        $calificacionPromedio = $califAvg ? round((float)$califAvg, 1) : null;
        $totalResenas = Resena::where('barberia_id', $barberiaId)->count();

        $servicios = Servicio::where('barberia_id', $barberiaId)->get();
        $productos = Producto::where('barberia_id', $barberiaId)->get();

        return view('superadmin.dashboard', compact(
            'barberia', 'barberos', 'clientesCount', 'citasHoy',
            'citasPendientes', 'citasConfirmadas', 'citasEnProceso', 'citasCompletadas', 'citasCanceladas',
            'ingresosRegistrados', 'ingresosEstimados',
            'serviciosMasSolicitados', 'productosBajoStock', 'proximasCitas',
            'calificacionPromedio', 'totalResenas',
            'servicios', 'productos'
        ));
    }

    public function regenerarCodigo()
    {
        $barberia = Barberia::findOrFail(Auth::user()->barberia_id);
        do {
            $codigo = strtoupper(Str::random(6));
        } while (Barberia::where('codigo_invitacion', $codigo)->exists());

        $barberia->codigo_invitacion = $codigo;
        $barberia->save();

        return back()->with('success', "Nuevo código de invitación generado: {$codigo}");
    }

    public function updateBranding(Request $request)
    {
        $barberia = Barberia::findOrFail(Auth::user()->barberia_id);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'digits:10'],
            'horarios' => ['nullable', 'string'],
            'redes' => ['nullable', 'string'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        // Los colores quedan fijos al tema oscuro urbano oficial (#09090b y #DC2626)
        $data['color_primario'] = '#09090b';
        $data['color_secundario'] = '#DC2626';

        if ($request->hasFile('logo')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('logo'), 'logos', 'logo_' . $barberia->id);
            $data['logo'] = $saved['path'];
        }

        $barberia->update($data);
        return back()->with('success', 'Logo e información de la barbería actualizados exitosamente.');
    }

    public function storeBarbero(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:10'],
            'telefono' => ['nullable', 'digits:10'],
            'descripcion' => ['nullable', 'string'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        $fotoPath = null;
        $fotoPublicId = null;
        if ($request->hasFile('foto')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('foto'), 'perfiles', 'barbero');
            $fotoPath = $saved['path'];
            $fotoPublicId = $saved['public_id'];
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'telefono' => $data['telefono'] ?? null,
            'descripcion' => $data['descripcion'] ?? 'Barbero especialista',
            'foto' => $fotoPath,
            'foto_public_id' => $fotoPublicId,
            'rol' => 'admin',
            'barberia_id' => Auth::user()->barberia_id,
        ]);

        return back()->with('success', 'Barbero registrado con éxito en tu equipo.');
    }

    public function updateBarbero(Request $request, $id)
    {
        $barbero = User::where('barberia_id', Auth::user()->barberia_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'digits:10'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($request->hasFile('foto')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('foto'), 'perfiles', 'barbero_' . $barbero->id);
            if (!empty($barbero->foto_public_id) && $saved['public_id']) {
                \App\Services\CloudinaryService::destroy($barbero->foto_public_id);
            }
            $data['foto'] = $saved['path'];
            $data['foto_public_id'] = $saved['public_id'];
        }

        $barbero->update($data);
        return back()->with('success', 'Datos del barbero actualizados correctamente.');
    }

    public function destroyBarbero($id)
    {
        $barbero = User::where('barberia_id', Auth::user()->barberia_id)
            ->where('rol', 'admin')
            ->findOrFail($id);
        $barbero->delete();

        return back()->with('success', 'Barbero dado de baja correctamente.');
    }

    public function storeServicio(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['required', 'integer', 'min:10'],
            'imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($request->hasFile('imagen')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('imagen'), 'servicios', 'serv');
            $data['imagen'] = $saved['path'];
            $data['imagen_public_id'] = $saved['public_id'];
        }

        Servicio::create($data);
        return back()->with('success', 'Servicio creado correctamente.');
    }

    public function updateServicio(Request $request, $id)
    {
        $servicio = Servicio::where('barberia_id', Auth::user()->barberia_id)->findOrFail($id);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['required', 'integer', 'min:10'],
            'imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($request->hasFile('imagen')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('imagen'), 'servicios', 'serv_' . $servicio->id);
            if (!empty($servicio->imagen_public_id) && $saved['public_id']) {
                \App\Services\CloudinaryService::destroy($servicio->imagen_public_id);
            }
            $data['imagen'] = $saved['path'];
            $data['imagen_public_id'] = $saved['public_id'];
        }

        $servicio->update($data);
        return back()->with('success', 'Servicio actualizado correctamente.');
    }

    public function destroyServicio($id)
    {
        $servicio = Servicio::where('barberia_id', Auth::user()->barberia_id)->findOrFail($id);
        $servicio->delete();
        return back()->with('success', 'Servicio eliminado correctamente.');
    }

    public function storeProducto(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($request->hasFile('imagen')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('imagen'), 'productos', 'prod');
            $data['imagen'] = $saved['path'];
            $data['imagen_public_id'] = $saved['public_id'];
        }

        Producto::create($data);
        return back()->with('success', 'Producto agregado al catálogo.');
    }

    public function updateProducto(Request $request, $id)
    {
        $producto = Producto::where('barberia_id', Auth::user()->barberia_id)->findOrFail($id);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif,jfif,heic,heif,svg,ico,tif,tiff', 'max:10240'],
        ]);

        if ($request->hasFile('imagen')) {
            $saved = \App\Services\CloudinaryService::uploadOrLocal($request->file('imagen'), 'productos', 'prod_' . $producto->id);
            if (!empty($producto->imagen_public_id) && $saved['public_id']) {
                \App\Services\CloudinaryService::destroy($producto->imagen_public_id);
            }
            $data['imagen'] = $saved['path'];
            $data['imagen_public_id'] = $saved['public_id'];
        }

        $producto->update($data);
        return back()->with('success', 'Producto e inventario actualizados exitosamente.');
    }

    public function destroyProducto($id)
    {
        $producto = Producto::where('barberia_id', Auth::user()->barberia_id)->findOrFail($id);
        $producto->delete();
        return back()->with('success', 'Producto eliminado.');
    }
}
