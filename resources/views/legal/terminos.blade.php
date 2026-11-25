@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4 text-sm text-zinc-300">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-black uppercase text-white">Términos de Uso</h1>
        <a href="{{ url()->previous() }}" class="px-3 py-1.5 rounded bg-zinc-800 text-xs uppercase font-bold">Volver</a>
    </div>
    <p>Plataforma tecnológica SaaS multi-inquilino desarrollada y operada bajo la firma <strong>ARC_FORT / Creado por ARC-FORT</strong>.</p>
    <p>Cada barbería registrada es responsable de la gestión de sus horarios, servicios, precios, productos y atención a sus clientes vinculados mediante código de invitación.</p>
</div>
@endsection
