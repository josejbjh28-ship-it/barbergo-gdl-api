<?php

namespace App\Http\Controllers;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\Producto;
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
            ->get();
        $clientesCount = User::where('barberia_id', $barberiaId)->where('rol', 'cliente')->count();
        $citasHoy = Cita::whereDate('fecha', now()->toDateString())->count();
        $servicios = Servicio::all();
        $productos = Producto::all();

        return view('superadmin.dashboard', compact(
            'barberia', 'barberos', 'clientesCount', 'citasHoy', 'servicios', 'productos'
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
            'telefono' => ['nullable', 'string', 'max:25'],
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
            'password' => ['required', 'string', 'min:6'],
            'telefono' => ['nullable', 'string', 'max:25'],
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

    public function destroyBarbero($id)
    {
        $barbero = User::where('barberia_id', Auth::user()->barberia_id)
            ->where('rol', 'admin')
            ->findOrFail($id);
        $barbero->delete();

        return back()->with('success', 'Barbero eliminado.');
    }

    public function storeServicio(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['required', 'integer', 'min:10'],
        ]);

        Servicio::create($data);
        return back()->with('success', 'Servicio creado correctamente.');
    }

    public function destroyServicio($id)
    {
        Servicio::findOrFail($id)->delete();
        return back()->with('success', 'Servicio eliminado.');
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

    public function destroyProducto($id)
    {
        Producto::findOrFail($id)->delete();
        return back()->with('success', 'Producto eliminado.');
    }
}
