@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-black uppercase text-white">Mi Agenda y Portafolio ({{ $user->name }})</h1>
            <p class="text-xs text-zinc-400">Gestiona tus citas asignadas, bloques horarios disponibles y galería de trabajos.</p>
        </div>
        <a href="{{ url()->previous() }}" class="px-4 py-2 rounded bg-zinc-800 text-xs font-bold uppercase">Volver</a>
    </div>

    <!-- Foto de Perfil / Logo Personal del Barbero -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
        <h2 class="text-lg font-bold uppercase text-accent mb-4">Mi Foto de Perfil / Logo Personal de Barbero</h2>
        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div class="flex-shrink-0 text-center">
                @if($user->foto)
                    <img src="{{ asset($user->foto) }}" alt="{{ $user->name }}" class="h-24 w-24 rounded-full object-cover border-4 border-red-600 shadow-xl mx-auto">
                    <span class="inline-block mt-2 px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-950 text-emerald-400 border border-emerald-800">Foto Activa</span>
                @else
                    <div class="h-24 w-24 rounded-full bg-zinc-950 border-4 border-dashed border-zinc-700 flex flex-col items-center justify-center font-black text-2xl text-red-500 shadow-inner mx-auto">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <span class="inline-block mt-2 px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-zinc-950 text-zinc-400 border border-zinc-800">Sin Foto Subida</span>
                @endif
            </div>

            <div class="flex-1 w-full space-y-3">
                <p class="text-xs text-zinc-300 leading-relaxed">
                    Esta es tu <strong>foto o logotipo personal de barbero</strong>. Al subirla o cambiarla, el <strong>Superadmin</strong> podrá verla inmediatamente en su lista de personal y todos los <strong>clientes</strong> la verán en la página de inicio, al reservar citas contigo y en el historial de servicios.
                </p>
                <form action="{{ route('barbero.foto.update') }}" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @csrf
                    <input type="file" name="foto" required accept="image/png,image/jpeg,image/webp" class="text-xs text-zinc-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-red-600 file:text-white hover:file:bg-red-700 cursor-pointer">
                    <button type="submit" class="px-5 py-2 rounded-lg btn-accent text-xs font-bold uppercase tracking-wider whitespace-nowrap">
                        Actualizar Mi Foto
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Citas Asignadas -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6 overflow-x-auto">
        <h2 class="text-lg font-bold uppercase text-accent mb-4">Citas Programadas</h2>
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-950 text-xs uppercase text-zinc-400">
                <tr>
                    <th class="p-3">Fecha y Hora</th>
                    <th class="p-3">Cliente</th>
                    <th class="p-3">Servicio</th>
                    <th class="p-3">Estado</th>
                    <th class="p-3 text-right">Cambiar Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($citas as $c)
                <tr>
                    <td class="p-3 font-mono text-xs">{{ $c->fecha }} | {{ substr($c->hora_inicio, 0, 5) }} - {{ substr($c->hora_fin, 0, 5) }}</td>
                    <td class="p-3 font-bold">{{ $c->cliente->name }} <span class="block text-xs text-zinc-400">{{ $c->cliente->telefono }}</span></td>
                    <td class="p-3">{{ $c->servicio->nombre }} (${{ $c->servicio->precio }})</td>
                    <td class="p-3"><span class="px-2 py-1 rounded bg-zinc-800 text-xs uppercase font-bold">{{ $c->estado }}</span></td>
                    <td class="p-3 text-right">
                        @if(in_array($c->estado, ['completada', 'cancelada']))
                            <span class="text-xs text-zinc-500 font-semibold italic">Finalizada</span>
                        @else
                        <form action="{{ route('barbero.citas.estado', $c->id) }}" method="POST" class="inline-flex gap-1">
                            @csrf
                            <select name="estado" class="bg-zinc-950 border border-zinc-700 rounded px-2 py-1 text-xs text-white">
                                <option value="pendiente" @selected($c->estado=='pendiente')>Pendiente</option>
                                <option value="confirmada" @selected($c->estado=='confirmada')>Confirmada</option>
                                <option value="en_proceso" @selected($c->estado=='en_proceso')>En Proceso</option>
                                <option value="completada" @selected($c->estado=='completada')>Completada</option>
                                <option value="cancelada" @selected($c->estado=='cancelada')>Cancelada</option>
                            </select>
                            <button class="px-3 py-1 rounded bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition">OK</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="p-4 text-center text-zinc-500">No tienes citas registradas todavía.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Horarios y Galería -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Horarios -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
            <h2 class="text-lg font-bold uppercase text-white mb-4">Mis Horarios Disponibles</h2>
            <form action="{{ route('barbero.horarios.store') }}" method="POST" class="grid grid-cols-3 gap-2 mb-4">
                @csrf
                <input type="date" name="fecha" required class="px-2 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs">
                <input type="time" name="hora_inicio" required class="px-2 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs">
                <input type="time" name="hora_fin" required class="px-2 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs">
                <button class="col-span-3 py-2 rounded btn-accent text-xs font-bold uppercase">Abrir Horario</button>
            </form>
            <ul class="divide-y divide-zinc-800 text-xs">
                @foreach($horarios as $h)
                <li class="py-2 flex justify-between items-center">
                    <span>{{ $h->fecha }} ({{ substr($h->hora_inicio,0,5) }} - {{ substr($h->hora_fin,0,5) }}) - <strong>{{ $h->disponible ? 'Libre' : 'Reservado' }}</strong></span>
                    <form action="{{ route('barbero.horarios.destroy', $h->id) }}" method="POST" onsubmit="return confirm('¿Eliminar horario?')">
                        @csrf @method('DELETE')
                        <button class="text-red-400">Eliminar</button>
                    </form>
                </li>
                @endforeach
            </ul>
        </div>

        <!-- Galería -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
            <h2 class="text-lg font-bold uppercase text-white mb-4">Mi Galería de Trabajos</h2>
            <form action="{{ route('barbero.galeria.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 mb-4">
                @csrf
                <input type="file" name="archivo" required class="w-full text-xs text-zinc-400">
                <p class="text-[11px] text-zinc-500">Formatos: JPG, PNG, WEBP, MP4 (Máx. 15 MB)</p>
                <button class="w-full py-2 rounded btn-accent text-xs font-bold uppercase">Subir al Portafolio</button>
            </form>
            <div class="grid grid-cols-3 gap-2">
                @foreach($galeria as $item)
                <div class="relative group border border-zinc-700 rounded overflow-hidden">
                    @if($item->tipo === 'video')
                        <video src="{{ asset($item->archivo) }}" class="w-full h-24 object-cover" controls></video>
                    @else
                        <img src="{{ asset($item->archivo) }}" class="w-full h-24 object-cover">
                    @endif
                    <form action="{{ route('barbero.galeria.destroy', $item->id) }}" method="POST" class="absolute top-1 right-1" onsubmit="return confirm('¿Borrar archivo?')">
                        @csrf @method('DELETE')
                        <button class="bg-red-600 text-white px-1.5 py-0.5 text-[10px] rounded">X</button>
                    </form>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
