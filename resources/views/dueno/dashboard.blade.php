@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="text-2xl font-black uppercase text-white">Panel del Dueño del Software</h1>
            <p class="text-xs text-zinc-400">Gestión global de barberías inquilinas y suscripciones (Aislamiento total de datos internos).</p>
        </div>
        <a href="{{ url()->previous() }}" class="px-4 py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-xs font-bold uppercase">Volver</a>
    </div>

    <!-- Alta de Nueva Barbería + Superadmin -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
        <h2 class="text-lg font-bold text-red-500 uppercase mb-4">Registrar Nueva Barbería & Superadmin</h2>
        <form action="{{ route('dueno.barberias.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs text-zinc-400 mb-1">Nombre de la Barbería *</label>
                <input type="text" name="nombre" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
            </div>
            <div>
                <label class="block text-xs text-zinc-400 mb-1">Vencimiento Suscripción *</label>
                <input type="date" name="fecha_vencimiento" value="{{ now()->addMonth()->toDateString() }}" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
            </div>
            <div>
                <label class="block text-xs text-zinc-400 mb-1">Teléfono</label>
                <input type="text" name="telefono" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
            </div>
            <div>
                <label class="block text-xs text-zinc-400 mb-1">Nombre del Superadmin *</label>
                <input type="text" name="superadmin_name" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
            </div>
            <div>
                <label class="block text-xs text-zinc-400 mb-1">Correo del Superadmin *</label>
                <input type="email" name="superadmin_email" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
            </div>
            <div>
                <label class="block text-xs text-zinc-400 mb-1">Contraseña Inicial *</label>
                <input type="password" name="superadmin_password" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
            </div>
            <div class="md:col-span-3">
                <button type="submit" class="px-6 py-2.5 rounded bg-red-600 hover:bg-red-700 font-bold text-sm uppercase">
                    Crear Barbería y Generar Código
                </button>
            </div>
        </form>
    </div>

    <!-- Tabla de Barberías -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-950 text-zinc-400 uppercase text-xs">
                <tr>
                    <th class="p-4">Barbería</th>
                    <th class="p-4">Código</th>
                    <th class="p-4">Superadmin</th>
                    <th class="p-4">Suscripción</th>
                    <th class="p-4">Estado</th>
                    <th class="p-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @foreach($barberias as $b)
                <tr>
                    <td class="p-4 font-bold text-white">{{ $b->nombre }}</td>
                    <td class="p-4"><span class="px-2 py-1 rounded bg-zinc-800 font-mono text-amber-400 font-bold">{{ $b->codigo_invitacion }}</span></td>
                    <td class="p-4 text-xs text-zinc-300">{{ $b->users->first()->email ?? 'N/A' }}</td>
                    <td class="p-4 text-xs">{{ $b->fecha_vencimiento->format('d/m/Y') }}</td>
                    <td class="p-4">
                        <span class="px-2 py-1 rounded text-xs font-bold uppercase {{ $b->estaActiva() ? 'bg-emerald-950 text-emerald-400' : 'bg-red-950 text-red-400' }}">
                            {{ $b->estaActiva() ? 'Activa' : 'Suspendida / Vencida' }}
                        </span>
                    </td>
                    <td class="p-4 text-right space-x-2">
                        <form action="{{ route('dueno.barberias.estado', $b->id) }}" method="POST" class="inline">
                            @csrf
                            <button class="px-3 py-1 rounded bg-amber-600/20 text-amber-400 border border-amber-600/40 text-xs">
                                {{ $b->estado === 'activa' ? 'Suspender' : 'Reactivar' }}
                            </button>
                        </form>
                        <form action="{{ route('dueno.barberias.destroy', $b->id) }}" method="POST" class="inline"
                              onsubmit="return confirm('CONFIRMACIÓN DOBLE: ¿Eliminar permanentemente {{ $b->nombre }} y todos sus datos?')">
                            @csrf @method('DELETE')
                            <button class="px-3 py-1 rounded bg-red-600/20 text-red-400 border border-red-600/40 text-xs">Eliminar</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
