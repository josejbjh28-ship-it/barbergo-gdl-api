@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-black uppercase text-white">Productos Disponibles en Sucursal</h1>
        <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded bg-zinc-800 text-xs uppercase font-bold">Volver</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @forelse($productos as $prod)
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-4 flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-white">{{ $prod->nombre }}</h3>
                <p class="text-xs text-zinc-400 mt-1">{{ $prod->descripcion ?? 'Producto profesional de barbería.' }}</p>
            </div>
            <div class="mt-4 pt-3 border-t border-zinc-800 flex justify-between items-center">
                <span class="text-lg font-black text-accent">${{ $prod->precio }}</span>
                <span class="text-xs text-zinc-400">Stock: {{ $prod->stock }}</span>
            </div>
        </div>
        @empty
        <p class="text-zinc-500 text-sm">No hay productos publicados por el momento.</p>
        @endforelse
    </div>
</div>
@endsection
