@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-black uppercase text-white">Contacto Directo</h1>
        <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded bg-zinc-800 text-xs uppercase font-bold">Volver</a>
    </div>

    <div class="space-y-2 text-sm text-zinc-300">
        <p><strong>Barbería:</strong> {{ $barberia->nombre }}</p>
        <p><strong>Dirección:</strong> {{ $barberia->direccion ?? 'No especificada' }}</p>
        <p><strong>Teléfono / WhatsApp:</strong> {{ $barberia->telefono ?? 'No especificado' }}</p>
        <p><strong>Horarios:</strong> {{ $barberia->horarios ?? 'Consultar disponibilidad' }}</p>
        <p><strong>Redes Sociales:</strong> {{ $barberia->redes ?? 'N/A' }}</p>
    </div>
</div>
@endsection
