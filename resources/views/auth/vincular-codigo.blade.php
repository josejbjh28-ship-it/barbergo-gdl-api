@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto mt-10 bg-zinc-900 border border-zinc-800 rounded-2xl p-6 shadow-xl">
    <h2 class="text-2xl font-black text-white uppercase mb-2">Vincular Barbería</h2>
    <p class="text-sm text-zinc-400 mb-6">
        Ingresa el código de invitación de <strong>6 caracteres alfanuméricos</strong> que te proporcionó tu barbería (Ejemplo de prueba: <code class="text-red-400">BARB01</code>).
    </p>

    <form action="{{ route('cliente.vincular.post') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs uppercase text-zinc-400 mb-1">Código de Invitación</label>
            <input type="text" name="codigo_invitacion" maxlength="6" required placeholder="Ej. BARB01"
                   class="w-full text-center text-2xl font-mono tracking-[0.4em] uppercase py-3 rounded-lg bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
        </div>
        <button type="submit" class="w-full py-3 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-bold uppercase tracking-wider transition shadow-lg shadow-blue-700/20">
            Conectar a mi Barbería
        </button>
    </form>

    <div class="mt-4 text-center">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-xs text-zinc-400 hover:text-white underline">Volver / Cerrar Sesión</button>
        </form>
    </div>
</div>
@endsection
