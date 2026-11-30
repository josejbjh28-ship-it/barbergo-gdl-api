@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @php
        $totalCanceladas = $citas->where('estado', 'cancelada')->count();
    @endphp
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h1 class="text-2xl font-black uppercase text-white">Mis Citas</h1>
        <div class="flex items-center gap-2">
            @if($totalCanceladas > 0)
                <form action="{{ route('cliente.citas.limpiar-canceladas') }}" method="POST" onsubmit="return confirm('¿Borrar todas las citas canceladas ({{ $totalCanceladas }}) de tu panel?')">
                    @csrf
                    @method('DELETE')
                    <button class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-red-600/20 text-zinc-300 hover:text-red-400 border border-zinc-700 hover:border-red-600/40 text-xs uppercase font-bold transition">
                        Limpiar Canceladas ({{ $totalCanceladas }})
                    </button>
                </form>
            @endif
            <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-zinc-700 text-xs uppercase font-bold transition">Volver</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($citas as $cita)
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 space-y-3">
            <div class="flex justify-between items-start">
                <div>
                    <h3 class="font-bold text-white text-base">{{ $cita->servicio->nombre }}</h3>
                    <div class="flex items-center gap-2 mt-1.5">
                        @if($cita->barbero->foto)
                            <img src="{{ asset($cita->barbero->foto) }}" alt="{{ $cita->barbero->name }}" class="h-6 w-6 rounded-full object-cover border border-red-600">
                        @else
                            <div class="h-6 w-6 rounded-full bg-zinc-800 border border-zinc-700 flex items-center justify-center text-[10px] text-red-500 font-bold">
                                {{ strtoupper(substr($cita->barbero->name, 0, 1)) }}
                            </div>
                        @endif
                        <span class="text-xs text-zinc-300">Barbero: <strong class="text-white">{{ $cita->barbero->name }}</strong></span>
                    </div>
                    <p class="text-xs font-mono text-zinc-400 mt-1">{{ $cita->fecha }} • {{ substr($cita->hora_inicio,0,5) }} hrs</p>
                </div>
                <div>
                    @if($cita->estado === 'confirmada' || $cita->estado === 'pendiente')
                        <span class="px-2.5 py-1 rounded text-xs font-bold uppercase bg-green-950/60 text-green-400 border border-green-800">
                            Confirmada
                        </span>
                    @elseif($cita->estado === 'en_proceso')
                        <span class="px-2.5 py-1 rounded text-xs font-bold uppercase bg-yellow-950/60 text-yellow-400 border border-yellow-800">
                            En Atención
                        </span>
                    @elseif($cita->estado === 'completada')
                        <span class="px-2.5 py-1 rounded text-xs font-bold uppercase bg-blue-950/60 text-blue-400 border border-blue-800">
                            Completada
                        </span>
                    @elseif($cita->estado === 'cancelada')
                        <span class="px-2.5 py-1 rounded text-xs font-bold uppercase bg-zinc-800 text-zinc-500 line-through">
                            Cancelada
                        </span>
                    @endif
                </div>
            </div>

            @if(in_array($cita->estado, ['pendiente', 'confirmada']))
                <form action="{{ route('cliente.citas.cancelar', $cita->id) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas cancelar esta cita?')">
                    @csrf
                    <button class="px-3 py-1.5 rounded bg-red-600/20 hover:bg-red-600/40 text-red-400 border border-red-600/40 text-xs font-bold transition">Cancelar Cita</button>
                </form>
            @elseif($cita->estado === 'cancelada')
                <form action="{{ route('cliente.citas.eliminar', $cita->id) }}" method="POST" onsubmit="return confirm('¿Borrar esta cita cancelada de tu panel?')">
                    @csrf
                    @method('DELETE')
                    <button class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-red-600/20 text-zinc-400 hover:text-red-400 border border-zinc-700 hover:border-red-600/40 text-xs font-bold transition">Borrar</button>
                </form>
            @endif

            @if($cita->estado === 'completada' && !$cita->resena)
                <form action="{{ route('cliente.citas.resena', $cita->id) }}" method="POST" class="pt-3 border-t border-zinc-800 space-y-2">
                    @csrf
                    <label class="block text-xs font-bold text-amber-400">Calificar Servicio (1 a 5 estrellas):</label>
                    <select name="calificacion" class="px-2 py-1 rounded bg-zinc-950 border border-zinc-700 text-xs">
                        <option value="5">★★★★★ (5 - Excelente)</option>
                        <option value="4">★★★★☆ (4 - Muy Bueno)</option>
                        <option value="3">★★★☆☆ (3 - Bueno)</option>
                        <option value="2">★★☆☆☆ (2 - Regular)</option>
                        <option value="1">★☆☆☆☆ (1 - Malo)</option>
                    </select>
                    <input type="text" name="comentario" placeholder="Escribe un breve comentario..." class="w-full px-3 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs">
                    <button class="px-4 py-1.5 rounded btn-accent text-xs font-bold uppercase">Enviar Reseña</button>
                </form>
            @elseif($cita->resena)
                <p class="text-xs text-amber-400 pt-2 border-t border-zinc-800">Tu calificación: {{ str_repeat('★', $cita->resena->calificacion) }} — "{{ $cita->resena->comentario }}"</p>
            @endif
        </div>
        @empty
        <p class="text-zinc-500 text-sm">Aún no tienes citas registradas.</p>
        @endforelse
    </div>
</div>
@endsection
