@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 md:p-8 flex flex-col md:flex-row justify-between items-center gap-6">
        <div>
            <span class="px-3 py-1 rounded-full bg-zinc-800 text-xs uppercase tracking-widest text-accent font-bold">Bienvenido a tu Barbería</span>
            <h1 class="text-3xl md:text-4xl font-black uppercase text-white mt-2">{{ $barberia->nombre }}</h1>
            <p class="text-sm text-zinc-400 mt-2">{{ $barberia->direccion }} &bull; {{ $barberia->horarios }}</p>
        </div>
        <a href="{{ route('cliente.agendar') }}" class="px-6 py-3 rounded-xl btn-accent font-black uppercase tracking-wider shadow-lg">
            Reservar Mi Cita Ahora
        </a>
    </div>

    <div>
        <h2 class="text-xl font-black uppercase text-white mb-4">Nuestros Barberos</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($barberos as $barbero)
            <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3 mb-3">
                        @if($barbero->foto)
                            <img src="{{ asset($barbero->foto) }}" alt="{{ $barbero->name }}" class="h-14 w-14 rounded-full object-cover border-2 border-red-600 shadow-md flex-shrink-0">
                        @else
                            <div class="h-14 w-14 rounded-full bg-zinc-800 border border-zinc-700 flex items-center justify-center font-black text-xl text-red-500 shadow-inner flex-shrink-0">
                                {{ strtoupper(substr($barbero->name, 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <h3 class="font-bold text-white text-base">{{ $barbero->name }}</h3>
                            @if($barbero->promedioCalificacion())
                                <span class="text-xs text-amber-400 font-bold">★ {{ $barbero->promedioCalificacion() }} / 5.0</span>
                                <span class="text-[10px] text-zinc-500">({{ $barbero->totalResenas() }} reseñas)</span>
                            @else
                                <span class="text-[11px] text-zinc-400 italic font-medium">Sin calificaciones</span>
                            @endif
                            <span class="block text-[11px] text-zinc-400 capitalize">{{ $barbero->rol === 'superadmin' ? 'Master Barber / Dueño' : 'Barbero Profesional' }}</span>
                        </div>
                    </div>
                    <p class="text-xs text-zinc-400 mb-4">{{ $barbero->descripcion ?? 'Especialista en cortes modernos y tradicionales.' }}</p>

                    @if($barbero->galeria->count() > 0)
                    <div class="grid grid-cols-3 gap-1.5 mb-4">
                        @foreach($barbero->galeria->take(3) as $g)
                            @if($g->tipo === 'imagen')
                                <img src="{{ asset($g->archivo) }}" class="h-16 w-full object-cover rounded">
                            @else
                                <video src="{{ asset($g->archivo) }}" class="h-16 w-full object-cover rounded"></video>
                            @endif
                        @endforeach
                    </div>
                    @endif
                </div>
                <a href="{{ route('cliente.agendar') }}" class="w-full text-center py-2 rounded bg-zinc-800 hover:bg-zinc-700 text-xs font-bold uppercase">
                    Agendar con {{ explode(' ', $barbero->name)[0] }}
                </a>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
