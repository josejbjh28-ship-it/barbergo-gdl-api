@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4 text-sm text-zinc-300">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-black uppercase text-white">Aviso de Privacidad</h1>
        <a href="{{ url()->previous() }}" class="px-3 py-1.5 rounded bg-zinc-800 text-xs uppercase font-bold">Volver</a>
    </div>
    <p><strong>ARC_FORT</strong> garantiza el aislamiento lógico y estricto de los datos de cada barbería mediante identificadores únicos de inquilino (<code>barberia_id</code>).</p>
    <p>Los datos personales (nombre, correo, teléfono e historial de citas) se emplean exclusivamente para la gestión de reservaciones y recordatorios dentro de la barbería seleccionada por el usuario.</p>
</div>
@endsection
