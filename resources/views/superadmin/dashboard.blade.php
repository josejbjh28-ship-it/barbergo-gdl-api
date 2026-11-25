@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="text-2xl font-black uppercase text-white">Panel Superadmin: {{ $barberia->nombre }}</h1>
            <p class="text-xs text-zinc-400">Código de invitación activo: <strong class="text-amber-400 font-mono text-base">{{ $barberia->codigo_invitacion }}</strong></p>
        </div>
        <div class="flex gap-2">
            <form action="{{ route('superadmin.codigo.regenerar') }}" method="POST" onsubmit="return confirm('¿Regenerar el código de invitación? El anterior dejará de funcionar.')">
                @csrf
                <button class="px-4 py-2 rounded bg-amber-600 text-black font-bold text-xs uppercase">Regenerar Código</button>
            </form>
            <a href="{{ url()->previous() }}" class="px-4 py-2 rounded bg-zinc-800 text-xs font-bold uppercase">Volver</a>
        </div>
    </div>

    <!-- Métricas -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-xs text-zinc-400 uppercase">Barberos Activos</span>
            <p class="text-3xl font-black text-white mt-1">{{ $barberos->count() }}</p>
        </div>
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-xs text-zinc-400 uppercase">Clientes Conectados</span>
            <p class="text-3xl font-black text-white mt-1">{{ $clientesCount }}</p>
        </div>
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-xs text-zinc-400 uppercase">Citas de Hoy</span>
            <p class="text-3xl font-black text-accent mt-1">{{ $citasHoy }}</p>
        </div>
    </div>

    <!-- Personalización Branding -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold uppercase text-accent">Datos y Logo Oficial de la Barbería</h2>
            <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-zinc-950 border border-zinc-800 text-[11px] text-zinc-300">
                <span class="w-2.5 h-2.5 rounded-full bg-red-600 animate-pulse"></span>
                <span>Paleta Oficial Fija: <strong>Negro Urbano & Acento Rojo (#DC2626)</strong></span>
            </div>
        </div>
        <form action="{{ route('superadmin.branding.update') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre de la Barbería</label>
                <input type="text" name="nombre" value="{{ $barberia->nombre }}" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Dirección</label>
                <input type="text" name="direccion" value="{{ $barberia->direccion }}" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Teléfono / WhatsApp</label>
                <input type="text" name="telefono" value="{{ $barberia->telefono }}" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
            </div>

            <!-- Logo Oficial de la Barbería (Superadmin) -->
            <div class="md:col-span-3 p-4 rounded-xl bg-zinc-950/80 border border-zinc-800">
                <label class="block text-xs font-bold uppercase tracking-wider text-white mb-2">Logo Oficial de la Barbería (Visible para Clientes y Personal)</label>
                <div class="flex flex-wrap items-center gap-4">
                    @if($barberia->logo)
                        <img src="{{ asset($barberia->logo) }}" alt="Logo de la Barbería" class="h-16 w-16 rounded-xl object-cover border-2 border-red-600 p-0.5 bg-zinc-900 shadow-lg">
                    @else
                        <div class="h-16 w-16 rounded-xl bg-zinc-900 border-2 border-dashed border-zinc-700 flex flex-col items-center justify-center text-zinc-500">
                            <span class="text-[10px] uppercase font-bold text-red-500">Sin Logo</span>
                        </div>
                    @endif
                    <div class="flex-1 min-w-[240px]">
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-zinc-400 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-bold file:bg-red-600 file:text-white hover:file:bg-red-700 cursor-pointer">
                        <span class="text-[11px] text-zinc-400 block mt-1">Sube el logotipo oficial de tu negocio. Se mostrará en el encabezado principal de la web.</span>
                    </div>
                </div>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Horarios de Atención</label>
                <input type="text" name="horarios" value="{{ $barberia->horarios }}" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Redes Sociales</label>
                <input type="text" name="redes" value="{{ $barberia->redes }}" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
            </div>
            <div class="md:col-span-3">
                <button type="submit" class="px-5 py-2.5 rounded btn-accent font-bold text-xs uppercase tracking-wider">Guardar Datos y Logo</button>
            </div>
        </form>
    </div>

    <!-- CRUD Barberos, Servicios y Productos -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Barberos -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5">
            <h3 class="font-bold uppercase text-white mb-3">Barberos (Admins)</h3>
            <form action="{{ route('superadmin.barberos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2 mb-4">
                @csrf
                <input type="text" name="name" placeholder="Nombre completo" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
                <input type="email" name="email" placeholder="Correo electrónico" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
                <input type="password" name="password" placeholder="Contraseña de acceso" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
                <input type="text" name="telefono" placeholder="Teléfono (opcional)" class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
                <div>
                    <label class="block text-[11px] text-zinc-400 mb-0.5">Foto de Perfil / Avatar (Opcional):</label>
                    <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-zinc-400 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[11px] file:bg-zinc-800 file:text-white">
                </div>
                <button class="w-full py-2 rounded btn-accent text-xs font-bold uppercase">Registrar Barbero</button>
            </form>
            <ul class="divide-y divide-zinc-800 text-xs">
                @foreach($barberos as $b)
                <li class="py-2.5 flex justify-between items-center gap-3">
                    <div class="flex items-center gap-2.5">
                        @if($b->foto)
                            <img src="{{ asset($b->foto) }}" alt="{{ $b->name }}" class="h-9 w-9 rounded-full object-cover border-2 border-red-600 shadow flex-shrink-0">
                        @else
                            <div class="h-9 w-9 rounded-full bg-zinc-800 border border-zinc-700 flex items-center justify-center font-black text-sm text-red-500 flex-shrink-0">
                                {{ strtoupper(substr($b->name, 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <span class="font-bold text-white block">{{ $b->name }}</span>
                            <span class="text-[10px] text-zinc-400">
                                <strong class="text-red-400">{{ $b->rol === 'superadmin' ? 'Dueño / Barbero' : 'Barbero' }}</strong>
                                @if($b->foto) &bull; <span class="text-emerald-400">Foto activa</span> @else &bull; <span class="text-zinc-500">Sin foto</span> @endif
                            </span>
                        </div>
                    </div>
                    @if($b->rol === 'admin')
                    <form action="{{ route('superadmin.barberos.destroy', $b->id) }}" method="POST" onsubmit="return confirm('¿Eliminar barbero?')">
                        @csrf @method('DELETE')
                        <button class="text-red-400 hover:text-red-300 font-bold hover:underline">Eliminar</button>
                    </form>
                    @endif
                </li>
                @endforeach
            </ul>
        </div>

        <!-- Servicios -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5">
            <h3 class="font-bold uppercase text-white mb-3">Servicios</h3>
            <form action="{{ route('superadmin.servicios.store') }}" method="POST" class="space-y-2 mb-4">
                @csrf
                <input type="text" name="nombre" placeholder="Nombre servicio" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" step="0.01" name="precio" placeholder="Precio ($)" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700">
                    <input type="number" name="duracion_minutos" placeholder="Minutos" value="30" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700">
                </div>
                <button class="w-full py-2 rounded btn-accent text-xs font-bold uppercase">Agregar Servicio</button>
            </form>
            <ul class="divide-y divide-zinc-800 text-xs">
                @foreach($servicios as $s)
                <li class="py-2 flex justify-between items-center">
                    <span>{{ $s->nombre }} - <strong>${{ $s->precio }}</strong> ({{ $s->duracion_minutos }}m)</span>
                    <form action="{{ route('superadmin.servicios.destroy', $s->id) }}" method="POST" onsubmit="return confirm('¿Eliminar servicio?')">
                        @csrf @method('DELETE')
                        <button class="text-red-400 hover:underline">Eliminar</button>
                    </form>
                </li>
                @endforeach
            </ul>
        </div>

        <!-- Productos -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5">
            <h3 class="font-bold uppercase text-white mb-3">Productos</h3>
            <form action="{{ route('superadmin.productos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2 mb-4">
                @csrf
                <input type="text" name="nombre" placeholder="Ej. Cera Matte" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" step="0.01" name="precio" placeholder="Precio ($)" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700">
                    <input type="number" name="stock" placeholder="Stock" value="10" required class="w-full px-3 py-1.5 text-sm rounded bg-zinc-950 border border-zinc-700">
                </div>
                <button class="w-full py-2 rounded btn-accent text-xs font-bold uppercase">Agregar Producto</button>
            </form>
            <ul class="divide-y divide-zinc-800 text-xs">
                @foreach($productos as $p)
                <li class="py-2 flex justify-between items-center">
                    <span>{{ $p->nombre }} - <strong>${{ $p->precio }}</strong> ({{ $p->stock }} disp.)</span>
                    <form action="{{ route('superadmin.productos.destroy', $p->id) }}" method="POST" onsubmit="return confirm('¿Eliminar producto?')">
                        @csrf @method('DELETE')
                        <button class="text-red-400 hover:underline">Eliminar</button>
                    </form>
                </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
