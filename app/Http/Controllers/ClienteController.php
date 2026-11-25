<?php

namespace App\Http\Controllers;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\HorarioDisponible;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Servicio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClienteController extends Controller
{
    public function inicio()
    {
        $user = Auth::user();
        $barberia = Barberia::findOrFail($user->barberia_id);
        $barberos = User::where('barberia_id', $barberia->id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->with(['galeria', 'resenasRecibidas.cliente'])
            ->get();

        return view('cliente.inicio', compact('barberia', 'barberos'));
    }

    public function agendarForm()
    {
        $barberiaId = Auth::user()->barberia_id;
        $barberos = User::where('barberia_id', $barberiaId)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->get();
        $servicios = Servicio::all();
        $horarios = HorarioDisponible::where('disponible', true)
            ->where('fecha', '>=', now()->toDateString())
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get();

        return view('cliente.agendar', compact('barberos', 'servicios', 'horarios'));
    }

    public function agendarStore(Request $request)
    {
        $request->validate([
            'barbero_id' => ['required', 'integer'],
            'servicio_id' => ['required', 'integer'],
            'horario_id' => ['required', 'integer'],
        ]);

        $user = Auth::user();

        // 1. Validar que el barbero pertenezca a la misma barbería del cliente
        $barbero = User::where('id', $request->barbero_id)
            ->where('barberia_id', $user->barberia_id)
            ->whereIn('rol', ['superadmin', 'admin'])
            ->first();

        if (!$barbero) {
            return back()->withErrors(['error' => 'El barbero seleccionado no pertenece a tu barbería asignada.']);
        }

        // 2. Validar que el servicio pertenezca a la barbería y esté activo
        $servicio = Servicio::where('id', $request->servicio_id)
            ->where('barberia_id', $user->barberia_id)
            ->where('activo', true)
            ->first();

        if (!$servicio) {
            return back()->withErrors(['error' => 'El servicio seleccionado no está disponible o no pertenece a tu barbería.']);
        }

        DB::beginTransaction();
        try {
            $horario = HorarioDisponible::where('id', $request->horario_id)
                ->where('barbero_id', $request->barbero_id)
                ->where('barberia_id', $user->barberia_id)
                ->lockForUpdate()
                ->first();

            if (!$horario || !$horario->disponible) {
                DB::rollBack();
                return back()->withErrors(['error' => 'Este horario ya fue reservado o no está disponible. Selecciona otro bloque.']);
            }

            // 3. Validar que no se agende en una fecha u hora pasada
            $fechaHora = Carbon::parse($horario->fecha . ' ' . $horario->hora_inicio);
            if ($fechaHora->isPast()) {
                DB::rollBack();
                return back()->withErrors(['error' => 'No es posible agendar una cita en una fecha u hora que ya transcurrió.']);
            }

            // 4. Verificar que no exista otra cita activa en el mismo rango
            $solapada = Cita::where('barbero_id', $request->barbero_id)
                ->where('fecha', $horario->fecha)
                ->where('hora_inicio', $horario->hora_inicio)
                ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
                ->exists();

            if ($solapada) {
                DB::rollBack();
                return back()->withErrors(['error' => 'Ya existe una cita activa para este barbero en el horario seleccionado.']);
            }

            $horario->disponible = false;
            $horario->save();

            Cita::create([
                'barberia_id' => $user->barberia_id,
                'cliente_id' => $user->id,
                'barbero_id' => $request->barbero_id,
                'servicio_id' => $servicio->id,
                'fecha' => $horario->fecha,
                'hora_inicio' => $horario->hora_inicio,
                'hora_fin' => $horario->hora_fin,
                'estado' => 'pendiente',
                'recordatorio_enviado' => false,
            ]);

            DB::commit();
            return redirect()->route('cliente.citas')->with('success', '¡Cita reservada con éxito! Ya puedes verla en tu panel de citas.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'No se pudo procesar la reserva: ' . $e->getMessage()]);
        }
    }

    public function misCitas()
    {
        $citas = Cita::where('cliente_id', Auth::id())
            ->with(['barbero', 'servicio', 'resena'])
            ->orderBy('fecha', 'desc')
            ->orderBy('hora_inicio', 'desc')
            ->get();

        return view('cliente.mis-citas', compact('citas'));
    }

    public function cancelarCita($id)
    {
        $cita = Cita::where('cliente_id', Auth::id())->findOrFail($id);

        if (!in_array($cita->estado, ['pendiente', 'confirmada'])) {
            return back()->withErrors(['error' => 'Solo se pueden cancelar citas pendientes o confirmadas.']);
        }

        $cita->estado = 'cancelada';
        $cita->save();

        HorarioDisponible::where('barbero_id', $cita->barbero_id)
            ->where('fecha', $cita->fecha)
            ->where('hora_inicio', $cita->hora_inicio)
            ->update(['disponible' => true]);

        return back()->with('success', 'Cita cancelada y horario liberado.');
    }

    public function storeResena(Request $request, $citaId)
    {
        $data = $request->validate([
            'calificacion' => ['required', 'integer', 'min:1', 'max:5'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        $cita = Cita::where('cliente_id', Auth::id())
            ->where('estado', 'completada')
            ->findOrFail($citaId);

        if ($cita->resena) {
            return back()->withErrors(['error' => 'Ya calificaste esta cita previamente.']);
        }

        Resena::create([
            'cita_id' => $cita->id,
            'cliente_id' => Auth::id(),
            'barbero_id' => $cita->barbero_id,
            'calificacion' => $data['calificacion'],
            'comentario' => $data['comentario'],
        ]);

        return back()->with('success', '¡Gracias por tu calificación!');
    }

    public function productos()
    {
        $productos = Producto::all();
        return view('cliente.productos', compact('productos'));
    }

    public function contacto()
    {
        $barberia = Barberia::findOrFail(Auth::user()->barberia_id);
        return view('cliente.contacto', compact('barberia'));
    }

    public function perfil()
    {
        $user = Auth::user();
        $barberia = Barberia::findOrFail($user->barberia_id);
        return view('cliente.perfil', compact('user', 'barberia'));
    }

    public function updatePerfil(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/perfiles'), $filename);
            $data['foto'] = 'uploads/perfiles/' . $filename;
        }

        $user->update($data);
        return back()->with('success', 'Perfil actualizado correctamente.');
    }
}
