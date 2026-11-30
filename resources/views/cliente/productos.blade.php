@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-black uppercase text-white">Productos Disponibles en Sucursal</h1>
        <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-zinc-700 text-xs uppercase font-bold transition">Volver</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @forelse($productos as $prod)
        <div class="group bg-zinc-900 border border-zinc-800 hover:border-red-600/50 rounded-2xl overflow-hidden flex flex-col justify-between shadow-lg transition">
            <div>
                <div class="relative h-44 w-full overflow-hidden bg-zinc-950 border-b border-zinc-800/80">
                    @if($prod->imagen && (str_starts_with($prod->imagen, 'http') || file_exists(public_path($prod->imagen))))
                        <img src="{{ str_starts_with($prod->imagen, 'http') ? $prod->imagen : asset($prod->imagen) }}" alt="{{ $prod->nombre }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-zinc-600 gap-1">
                            <span class="text-3xl">🧴</span>
                            <span class="text-[10px] uppercase tracking-wider font-bold">Sin imagen</span>
                        </div>
                    @endif
                </div>
                <div class="p-4">
                    <h3 class="font-bold text-white text-base">{{ $prod->nombre }}</h3>
                    <p class="text-xs text-zinc-400 mt-1 leading-relaxed">{{ $prod->descripcion ?? 'Producto profesional de barbería.' }}</p>
                </div>
            </div>
            <div class="px-4 pb-4 pt-3 border-t border-zinc-800 flex justify-between items-center">
                <span class="text-lg font-black text-accent">${{ number_format($prod->precio, 2) }}</span>
                <span class="text-xs text-zinc-400">Stock: {{ $prod->stock }}</span>
            </div>
        </div>
        @empty
        <p class="text-zinc-500 text-sm">No hay productos publicados por el momento.</p>
        @endforelse
    </div>
</div>
@endsection
