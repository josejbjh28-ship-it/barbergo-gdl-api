<?php

namespace App\Http\Controllers;

use App\Models\Barberia;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function dashboard()
    {
        $barberias = Barberia::with(['users' => function ($q) {
            $q->where('rol', 'superadmin');
        }])->orderBy('created_at', 'desc')->get();

        return view('dueno.dashboard', compact('barberias'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:today'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'superadmin_name' => ['required', 'string', 'max:255'],
            'superadmin_email' => ['required', 'email', 'unique:users,email'],
            'superadmin_password' => ['required', 'string', 'min:6'],
        ]);

        do {
            $codigo = strtoupper(Str::random(6));
        } while (Barberia::where('codigo_invitacion', $codigo)->exists());

        $barberia = Barberia::create([
            'nombre' => $data['nombre'],
            'codigo_invitacion' => $codigo,
            'estado' => 'activa',
            'fecha_vencimiento' => $data['fecha_vencimiento'],
            'direccion' => $data['direccion'] ?? 'Dirección por definir',
            'telefono' => $data['telefono'] ?? '',
            'horarios' => 'Lunes a Sábado: 10:00 AM - 8:00 PM',
        ]);

        User::create([
            'name' => $data['superadmin_name'],
            'email' => $data['superadmin_email'],
            'password' => Hash::make($data['superadmin_password']),
            'rol' => 'superadmin',
            'barberia_id' => $barberia->id,
        ]);

        return back()->with('success', "Barbería '{$barberia->nombre}' creada con código {$codigo}.");
    }

    public function update(Request $request, $id)
    {
        $barberia = Barberia::findOrFail($id);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'fecha_vencimiento' => ['required', 'date'],
            'estado' => ['required', 'in:activa,suspendida'],
        ]);

        $barberia->update($data);
        return back()->with('success', 'Datos y suscripción de la barbería actualizados.');
    }

    public function toggleEstado($id)
    {
        $barberia = Barberia::findOrFail($id);
        $barberia->estado = $barberia->estado === 'activa' ? 'suspendida' : 'activa';
        $barberia->save();

        return back()->with('success', "Estado cambiado a: {$barberia->estado}.");
    }

    public function destroy($id)
    {
        $barberia = Barberia::findOrFail($id);
        User::where('barberia_id', $barberia->id)->delete();
        $barberia->delete();

        return back()->with('success', 'Barbería y todos sus registros eliminados permanentemente.');
    }
}
