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
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        // Los colores quedan fijos al tema oscuro urbano oficial (#09090b y #DC2626)
        $data['color_primario'] = '#09090b';
        $data['color_secundario'] = '#DC2626';

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo_' . $barberia->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/logos'), $filename);
            $data['logo'] = 'uploads/logos/' . $filename;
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
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $filename = 'barbero_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/perfiles'), $filename);
            $fotoPath = 'uploads/perfiles/' . $filename;
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'telefono' => $data['telefono'] ?? null,
            'descripcion' => $data['descripcion'] ?? 'Barbero especialista',
            'foto' => $fotoPath,
            'rol' => 'admin',
            'barberia_id' => Auth::user()->barberia_id,
        ]);

        return back()->with('success', 'Barbero registrado con éxito en tu equipo.');
    }

    public function updateBarbero(Request $request, $id)
    {
        $barbero = User::where('barberia_id', Auth::user()->barberia_id)
            ->where('rol', 'admin')
            ->findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'digits:10'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $filename = 'barbero_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/perfiles'), $filename);
            $data['foto'] = 'uploads/perfiles/' . $filename;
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('imagen')) {
            $dir = public_path('uploads/servicios');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('imagen');
            $filename = 'serv_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $data['imagen'] = 'uploads/servicios/' . $filename;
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('imagen')) {
            $dir = public_path('uploads/servicios');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('imagen');
            $filename = 'serv_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $data['imagen'] = 'uploads/servicios/' . $filename;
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('imagen')) {
            $file = $request->file('imagen');
            $filename = 'prod_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/productos'), $filename);
            $data['imagen'] = 'uploads/productos/' . $filename;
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('imagen')) {
            $file = $request->file('imagen');
            $filename = 'prod_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/productos'), $filename);
            $data['imagen'] = 'uploads/productos/' . $filename;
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
