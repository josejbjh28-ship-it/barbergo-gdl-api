@extends('layouts.app')

@section('content')
<div class="max-w-lg mx-auto bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-black uppercase text-white">Mi Perfil</h1>
        <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded bg-zinc-800 text-xs uppercase font-bold">Volver</a>
    </div>

    <div class="p-3 rounded-lg bg-zinc-950 border border-zinc-800 text-xs">
        Conectado a: <strong class="text-accent">{{ $barberia->nombre }}</strong> (Código: <span class="font-mono">{{ $barberia->codigo_invitacion }}</span>)
    </div>

    <form action="{{ route('cliente.perfil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs text-zinc-400 mb-1">Nombre Completo</label>
            <input type="text" name="name" value="{{ $user->name }}" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
        </div>
        <div>
            <label class="block text-xs text-zinc-400 mb-1">Teléfono</label>
            <input type="text" name="telefono" value="{{ $user->telefono }}" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700">
        </div>
        <div>
            <label class="block text-xs text-zinc-400 mb-1">Foto de Perfil</label>
            <input type="file" name="foto" class="w-full text-xs text-zinc-400">
        </div>
        <button type="submit" class="w-full py-2.5 rounded btn-accent font-bold uppercase text-xs">Actualizar Perfil</button>
    </form>
</div>
@endsection
