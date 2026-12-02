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
            <label class="block text-xs text-zinc-300 mb-1">Nombre Completo</label>
            <input type="text" name="name" value="{{ $user->name }}" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white">
        </div>
        <div>
            <label class="block text-xs text-zinc-300 mb-1">Teléfono</label>
            <input type="tel" name="telefono" value="{{ preg_replace('/[^0-9]/', '', $user->telefono ?? '') }}" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Ingresa exactamente 10 dígitos numéricos (ej. 3312345678)" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" placeholder="10 dígitos (ej. 3312345678)" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white">
        </div>
        <div>
            <label class="block text-xs text-zinc-300 mb-1">Foto de Perfil</label>
            <input type="file" name="foto" accept="image/*,.webp,.avif,.heic,.heif,.jfif" class="w-full text-xs text-zinc-300 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-bold file:bg-blue-700 file:text-white hover:file:bg-blue-800 cursor-pointer">
        </div>
        <button type="submit" class="w-full py-2.5 rounded btn-accent font-bold uppercase text-xs">Actualizar Perfil</button>
    </form>

    <!-- Sección: Cambiar de Barbería -->
    <div class="pt-5 mt-5 border-t border-zinc-800 space-y-3">
        <div>
            <h2 class="text-sm font-black uppercase text-white tracking-wider">Cambiar de Barbería</h2>
            <p class="text-xs text-zinc-400 mt-1">
                ¿Quieres cambiarte a otro establecimiento? Al desconectarte de <strong class="text-zinc-200">{{ $barberia->nombre }}</strong>, se te pedirá el código de invitación de tu nueva barbería.
            </p>
        </div>
        <form action="{{ route('cliente.perfil.desvincular') }}" method="POST"
              onsubmit="return confirm('¿Seguro que deseas desconectarte de {{ addslashes($barberia->nombre) }}? Podrás vincular otra barbería ingresando su código.')">
            @csrf
            <button type="submit" class="w-full py-2.5 rounded-lg bg-red-600/15 hover:bg-red-600 text-red-400 hover:text-white border border-red-600/40 font-bold uppercase text-xs tracking-wider transition">
                Desconectarme de esta Barbería
            </button>
        </form>
    </div>
</div>
@endsection
