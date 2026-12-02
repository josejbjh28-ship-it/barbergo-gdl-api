@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <!-- Encabezado con Código de Invitación y Acciones -->
    <div class="flex flex-wrap justify-between items-center gap-4 bg-zinc-900 border border-zinc-800 p-6 rounded-2xl">
        <div class="flex items-center gap-4">
            @if($barberia->logo)
                <img src="{{ asset($barberia->logo) }}" alt="Logo" class="h-14 w-14 rounded-xl object-cover border-2 border-red-600 p-0.5 bg-zinc-950 shadow-lg">
            @else
                <div class="h-14 w-14 rounded-xl bg-zinc-950 border border-zinc-800 flex items-center justify-center font-black text-red-500 text-lg">
                    {{ strtoupper(substr($barberia->nombre, 0, 2)) }}
                </div>
            @endif
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-black uppercase text-white">{{ $barberia->nombre }}</h1>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-red-600/20 text-red-400 border border-red-600/30">Superadmin</span>
                </div>
                <p class="text-xs text-zinc-400 mt-0.5">Código de vinculación para clientes: <strong class="text-amber-400 font-mono text-sm tracking-wider">{{ $barberia->codigo_invitacion }}</strong></p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('superadmin.codigo.regenerar') }}" method="POST" onsubmit="return confirm('¿Regenerar el código de invitación? El código actual dejará de funcionar para nuevos clientes.')">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600/20 hover:bg-amber-600/30 text-amber-400 border border-amber-600/40 font-bold text-xs uppercase tracking-wider transition">
                    Regenerar Código
                </button>
            </form>
            <a href="{{ route('barbero.citas') }}" class="px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-lg shadow-blue-700/20">
                Mi Agenda Personal
            </a>
            <button onclick="abrirModalWhatsAppBarberia()" class="px-4 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white font-bold text-xs uppercase tracking-wider transition shadow-lg shadow-green-600/20 flex items-center gap-1.5">
                <span>📱</span> Conectar WhatsApp Barbería
            </button>
        </div>
    </div>

    <!-- 1. Tarjetas de Métricas Principales (Reales de Base de Datos) -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Ingresos Registrados -->
        <div class="bg-zinc-900 border border-zinc-800 p-5 rounded-xl shadow-lg">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Ingresos Registrados (Cobrado)</span>
            <p class="text-2xl font-black text-emerald-400 mt-1">${{ number_format($ingresosRegistrados, 2) }}</p>
            <span class="text-[10px] text-zinc-500 mt-1 block">Proveniente de {{ $citasCompletadas }} citas completadas</span>
        </div>

        <!-- Ingresos Estimados (Proyectados) -->
        <div class="bg-zinc-900 border border-zinc-800 p-5 rounded-xl shadow-lg">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Ingresos Estimados (Proyección)</span>
            <p class="text-2xl font-black text-amber-400 mt-1">${{ number_format($ingresosEstimados, 2) }}</p>
            <span class="text-[10px] text-zinc-500 mt-1 block">{{ $citasPendientes + $citasConfirmadas + $citasEnProceso }} citas pendientes/confirmadas</span>
        </div>

        <!-- Citas de Hoy y Estado -->
        <div class="bg-zinc-900 border border-zinc-800 p-5 rounded-xl shadow-lg">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Citas del Día de Hoy</span>
            <p class="text-2xl font-black text-red-500 mt-1">{{ $citasHoy }}</p>
            <span class="text-[10px] text-zinc-400 mt-1 block">Pend: {{ $citasPendientes }} &bull; Conf: {{ $citasConfirmadas }} &bull; En proc: {{ $citasEnProceso }}</span>
        </div>

        <!-- Calificación Promedio -->
        <div class="bg-zinc-900 border border-zinc-800 p-5 rounded-xl shadow-lg">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Calificación Promedio</span>
            @if($calificacionPromedio)
                <p class="text-2xl font-black text-amber-400 mt-1 flex items-center gap-1.5">
                    ★ {{ $calificacionPromedio }} <span class="text-xs text-zinc-400 font-normal">/ 5.0</span>
                </p>
                <span class="text-[10px] text-zinc-500 mt-1 block">Basado en {{ $totalResenas }} reseñas de clientes</span>
            @else
                <p class="text-lg font-bold text-zinc-400 mt-2">Sin calificaciones</p>
                <span class="text-[10px] text-zinc-500 mt-1 block">Aún no hay reseñas registradas</span>
            @endif
        </div>
    </div>

    <!-- 2. Alertas Operativas y Próximas Citas -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Próximas Citas -->
        <div class="lg:col-span-2 bg-zinc-900 border border-zinc-800 rounded-xl p-5 shadow-lg">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold uppercase text-white text-xs tracking-wider flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-red-600"></span> Próximas Citas en Agenda
                </h3>
                <span class="text-[11px] text-zinc-400">Hoy y próximos turnos</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-zinc-950 text-zinc-400 uppercase text-[10px]">
                        <tr>
                            <th class="p-2.5">Fecha / Hora</th>
                            <th class="p-2.5">Cliente</th>
                            <th class="p-2.5">Barbero</th>
                            <th class="p-2.5">Servicio</th>
                            <th class="p-2.5">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @forelse($proximasCitas as $c)
                        <tr class="hover:bg-zinc-800/40">
                            <td class="p-2.5 font-bold text-white whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($c->fecha)->format('d/m/Y') }} &bull; {{ substr($c->hora_inicio, 0, 5) }}
                            </td>
                            <td class="p-2.5 text-zinc-300">{{ $c->cliente?->name ?? 'Cliente' }}</td>
                            <td class="p-2.5 text-zinc-300 font-semibold">{{ $c->barbero?->name ?? 'Barbero' }}</td>
                            <td class="p-2.5 text-zinc-300">{{ $c->servicio?->nombre ?? 'Servicio' }}</td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    @if($c->estado === 'confirmada') bg-emerald-950 text-emerald-400 border border-emerald-800/50
                                    @elseif($c->estado === 'pendiente') bg-amber-950 text-amber-400 border border-amber-800/50
                                    @elseif($c->estado === 'en_proceso') bg-blue-950 text-blue-400 border border-blue-800/50
                                    @endif">
                                    {{ $c->estado }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-zinc-500">No hay citas próximas programadas.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Alertas de Stock y Servicios Populares -->
        <div class="space-y-4">
            <!-- Alerta Stock Bajo -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 shadow-lg">
                <h4 class="font-bold uppercase text-xs tracking-wider text-amber-400 mb-3 flex items-center gap-2">
                    ⚠ Alerta de Stock Crítico (≤ 5)
                </h4>
                @if($productosBajoStock->count() > 0)
                    <ul class="divide-y divide-zinc-800 text-xs">
                        @foreach($productosBajoStock as $pb)
                        <li class="py-2 flex justify-between items-center">
                            <span class="text-zinc-300 font-semibold">{{ $pb->nombre }}</span>
                            <span class="px-2 py-0.5 rounded bg-red-950 text-red-400 font-bold text-[10px] border border-red-800/50">
                                {{ $pb->stock }} unid.
                            </span>
                        </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-zinc-500">Todo el inventario cuenta con stock suficiente.</p>
                @endif
            </div>

            <!-- Servicios Más Solicitados -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 shadow-lg">
                <h4 class="font-bold uppercase text-xs tracking-wider text-white mb-3">
                    Top Servicios Más Demandados
                </h4>
                <ul class="divide-y divide-zinc-800 text-xs">
                    @forelse($serviciosMasSolicitados as $idx => $sm)
                    <li class="py-2 flex justify-between items-center">
                        <span class="text-zinc-300"><strong class="text-red-500">#{{ $idx + 1 }}</strong> {{ $sm->nombre }}</span>
                        <span class="text-zinc-400 font-semibold">{{ $sm->citas_count }} citas</span>
                    </li>
                    @empty
                    <li class="py-2 text-zinc-500">Sin historial de citas suficiente.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <!-- 3. Personalización de Marca y Branding Oficial -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6 shadow-xl">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-base font-bold uppercase text-white flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span> Identidad y Datos Oficiales de la Barbería
            </h2>
            <div class="text-[11px] text-zinc-400">
                Paleta Oficial: <strong class="text-red-500">Negro Carbón (#09090b) & Rojo Racing (#DC2626)</strong>
            </div>
        </div>
        <form action="{{ route('superadmin.branding.update') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre Comercial de la Barbería *</label>
                <input type="text" name="nombre" value="{{ $barberia->nombre }}" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Dirección Física</label>
                <input type="text" name="direccion" value="{{ $barberia->direccion }}" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Teléfono / WhatsApp de Contacto</label>
                <input type="tel" name="telefono" value="{{ preg_replace('/[^0-9]/', '', $barberia->telefono ?? '') }}" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Ingresa exactamente 10 dígitos numéricos" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" placeholder="10 dígitos (ej. 3312345678)" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>

            <!-- Logotipo Oficial -->
            <div class="md:col-span-3 p-4 rounded-xl bg-zinc-950/80 border border-zinc-800">
                <label class="block text-xs font-bold uppercase tracking-wider text-white mb-2">Logotipo Oficial de la Barbería</label>
                <div class="flex flex-wrap items-center gap-4">
                    @if($barberia->logo)
                        <img src="{{ asset($barberia->logo) }}" alt="Logo" class="h-14 w-14 rounded-xl object-cover border-2 border-red-600 p-0.5 bg-zinc-900 shadow-lg">
                    @else
                        <div class="h-14 w-14 rounded-xl bg-zinc-900 border border-zinc-700 flex items-center justify-center font-bold text-xs text-red-500">
                            Sin Logo
                        </div>
                    @endif
                    <div class="flex-1 min-w-[240px]">
                        <input type="file" name="logo" accept="image/*,.webp,.avif,.heic,.heif,.jfif" class="w-full text-xs text-zinc-400 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-bold file:bg-blue-700 file:text-white hover:file:bg-blue-800 cursor-pointer">
                        <span class="text-[11px] text-zinc-500 block mt-1">Sube una imagen (PNG, JPG, WEBP, AVIF, GIF, HEIC) de hasta 10 MB. Se reflejará automáticamente en la cabecera del portal.</span>
                    </div>
                </div>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Horarios Generales de Operación</label>
                <input type="text" name="horarios" value="{{ $barberia->horarios }}" placeholder="Ej. Lunes a Sábado de 10:00 AM a 8:00 PM" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Redes Sociales / Instagram</label>
                <input type="text" name="redes" value="{{ $barberia->redes }}" placeholder="Ej. @arcfortbarber" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div class="md:col-span-3 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded bg-blue-700 hover:bg-blue-800 font-bold text-xs uppercase tracking-wider text-white transition shadow-lg shadow-blue-700/20">
                    Guardar Cambios de Identidad
                </button>
            </div>
        </form>
    </div>

    <!-- 4. CRUD de Barberos, Servicios y Productos con Edición Completa -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- A. Barberos (Equipo) -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 shadow-lg flex flex-col justify-between">
            <div>
                <h3 class="font-bold uppercase text-white text-xs tracking-wider mb-3 flex items-center justify-between">
                    <span>Barberos & Especialistas</span>
                    <span class="text-[10px] font-normal text-zinc-400 font-mono">{{ $barberos->count() }} miembros</span>
                </h3>

                <!-- Formulario Alta Barbero -->
                <form action="{{ route('superadmin.barberos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2 mb-4 p-3 bg-zinc-950 rounded-lg border border-zinc-800/80">
                    @csrf
                    <input type="text" name="name" placeholder="Nombre completo" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <input type="email" name="email" placeholder="Correo electrónico" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <input type="password" name="password" placeholder="Contraseña (6 a 10 caracteres)" required minlength="6" maxlength="10" class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <input type="tel" name="telefono" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Ingresa exactamente 10 dígitos numéricos" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" placeholder="Teléfono WhatsApp (10 dígitos)" class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <input type="text" name="descripcion" placeholder="Especialidad (ej. Fade, Navaja)" class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <div>
                        <label class="block text-[10px] text-zinc-400 mb-0.5">Foto de Perfil (Opcional):</label>
                        <input type="file" name="foto" accept="image/*,.webp,.avif,.heic,.heif,.jfif" data-cropper="1:1" class="w-full text-[11px] text-zinc-400 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-zinc-800 file:text-white">
                    </div>
                    <button type="submit" class="w-full py-2 rounded bg-blue-700 hover:bg-blue-800 text-white font-bold text-xs uppercase tracking-wider transition">
                        Registrar Barbero
                    </button>
                </form>

                <!-- Lista de Barberos con Acciones de Edición y Eliminación -->
                <ul class="divide-y divide-zinc-800 text-xs">
                    @foreach($barberos as $b)
                    <li class="py-2.5 flex justify-between items-center gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($b->foto)
                                <img src="{{ asset($b->foto) }}" alt="{{ $b->name }}" class="h-8 w-8 rounded-full object-cover border border-red-600 shadow flex-shrink-0">
                            @else
                                <div class="h-8 w-8 rounded-full bg-zinc-800 border border-zinc-700 flex items-center justify-center font-black text-xs text-red-500 flex-shrink-0">
                                    {{ strtoupper(substr($b->name, 0, 1)) }}
                                </div>
                            @endif
                            <div class="truncate">
                                <span class="font-bold text-white block truncate">{{ $b->name }}</span>
                                <span class="text-[10px] text-zinc-400">
                                    <strong class="text-red-400">{{ $b->rol === 'superadmin' ? 'Dueño / Barbero' : 'Barbero' }}</strong>
                                    @if($b->promedioCalificacion())
                                        &bull; ★ {{ $b->promedioCalificacion() }} ({{ $b->resenas_recibidas_count }})
                                    @else
                                        &bull; <span class="text-zinc-500">Sin reseñas</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            <button type="button" onclick="openEditBarbero({{ $b->id }}, '{{ addslashes($b->name) }}', '{{ addslashes($b->telefono ?? '') }}', '{{ addslashes($b->descripcion ?? '') }}')" class="px-2 py-1 rounded bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-[10px] font-bold">
                                Editar
                            </button>
                            @if($b->rol === 'admin')
                            <form action="{{ route('superadmin.barberos.destroy', $b->id) }}" method="POST" onsubmit="return confirm('¿Dar de baja a {{ $b->name }}? Se conservará su historial de citas pasadas.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2 py-1 rounded bg-red-600/10 text-red-400 hover:bg-red-600 hover:text-white border border-red-600/30 text-[10px] font-bold">
                                    Baja
                                </button>
                            </form>
                            @endif
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <!-- B. Servicios -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 shadow-lg flex flex-col justify-between">
            <div>
                <h3 class="font-bold uppercase text-white text-xs tracking-wider mb-3 flex items-center justify-between">
                    <span>Catálogo de Servicios</span>
                    <span class="text-[10px] font-mono text-zinc-400">{{ $servicios->count() }} activos</span>
                </h3>

                <!-- Formulario Alta Servicio -->
                <form action="{{ route('superadmin.servicios.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2 mb-4 p-3 bg-zinc-950 rounded-lg border border-zinc-800/80">
                    @csrf
                    <input type="text" name="nombre" placeholder="Nombre (ej. Corte Fade)" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <input type="text" name="descripcion" placeholder="Descripción breve" class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" step="0.01" name="precio" placeholder="Precio ($ MXN)" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                        <input type="number" name="duracion_minutos" placeholder="Duración (min)" value="30" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] text-zinc-400 mb-0.5">Imagen del Servicio (Opcional):</label>
                        <input type="file" name="imagen" accept="image/*,.webp,.avif,.heic,.heif,.jfif" data-cropper="16:10" class="w-full text-[11px] text-zinc-400 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-zinc-800 file:text-white">
                    </div>
                    <button type="submit" class="w-full py-2 rounded bg-blue-700 hover:bg-blue-800 text-white font-bold text-xs uppercase tracking-wider transition">
                        Agregar Servicio
                    </button>
                </form>

                <!-- Lista de Servicios con Edición y Eliminación -->
                <ul class="divide-y divide-zinc-800 text-xs">
                    @foreach($servicios as $s)
                    <li class="py-2.5 flex justify-between items-center gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($s->imagen && (str_starts_with($s->imagen, 'http') || file_exists(public_path($s->imagen))))
                                <img src="{{ asset($s->imagen) }}" alt="{{ $s->nombre }}" class="h-8 w-10 rounded object-cover border border-zinc-700 flex-shrink-0">
                            @else
                                <img src="{{ asset('images/barbergo/servicios/corte-cabello.jpg') }}" alt="{{ $s->nombre }}" class="h-8 w-10 rounded object-cover border border-zinc-800 opacity-60 flex-shrink-0">
                            @endif
                            <div class="truncate">
                                <span class="font-bold text-white block truncate">{{ $s->nombre }}</span>
                                <span class="text-[10px] text-zinc-400">${{ number_format($s->precio, 2) }} &bull; {{ $s->duracion_minutos }} mins</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            <button type="button" onclick="openEditServicio({{ $s->id }}, '{{ addslashes($s->nombre) }}', '{{ addslashes($s->descripcion ?? '') }}', {{ $s->precio }}, {{ $s->duracion_minutos }})" class="px-2 py-1 rounded bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-[10px] font-bold">
                                Editar
                            </button>
                            <form action="{{ route('superadmin.servicios.destroy', $s->id) }}" method="POST" onsubmit="return confirm('¿Eliminar servicio {{ $s->nombre }}? Sus citas históricas no se borrarán.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2 py-1 rounded bg-red-600/10 text-red-400 hover:bg-red-600 hover:text-white border border-red-600/30 text-[10px] font-bold">
                                    Baja
                                </button>
                            </form>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <!-- C. Productos -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-5 shadow-lg flex flex-col justify-between">
            <div>
                <h3 class="font-bold uppercase text-white text-xs tracking-wider mb-3 flex items-center justify-between">
                    <span>Inventario de Productos</span>
                    <span class="text-[10px] font-mono text-zinc-400">{{ $productos->count() }} ítems</span>
                </h3>

                <!-- Formulario Alta Producto -->
                <form action="{{ route('superadmin.productos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2 mb-4 p-3 bg-zinc-950 rounded-lg border border-zinc-800/80">
                    @csrf
                    <input type="text" name="nombre" placeholder="Nombre (ej. Cera Matte Arcilla)" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <input type="text" name="descripcion" placeholder="Descripción breve" class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" step="0.01" name="precio" placeholder="Precio ($)" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                        <input type="number" name="stock" placeholder="Stock inicial" value="10" required class="w-full px-2.5 py-1.5 text-xs rounded bg-zinc-900 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] text-zinc-400 mb-0.5">Imagen del Producto (Opcional):</label>
                        <input type="file" name="imagen" accept="image/*,.webp,.avif,.heic,.heif,.jfif" data-cropper="16:10" class="w-full text-[11px] text-zinc-400 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-zinc-800 file:text-white">
                    </div>
                    <button type="submit" class="w-full py-2 rounded bg-blue-700 hover:bg-blue-800 text-white font-bold text-xs uppercase tracking-wider transition">
                        Agregar Producto
                    </button>
                </form>

                <!-- Lista de Productos con Edición y Eliminación -->
                <ul class="divide-y divide-zinc-800 text-xs">
                    @foreach($productos as $p)
                    <li class="py-2.5 flex justify-between items-center gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($p->imagen && (str_starts_with($p->imagen, 'http') || file_exists(public_path($p->imagen))))
                                <img src="{{ asset($p->imagen) }}" alt="{{ $p->nombre }}" class="h-8 w-10 rounded object-cover border border-zinc-700 flex-shrink-0">
                            @else
                                <div class="h-8 w-10 rounded bg-zinc-800 border border-zinc-700 flex items-center justify-center text-xs flex-shrink-0">🧴</div>
                            @endif
                            <div class="truncate">
                                <span class="font-bold text-white block truncate">{{ $p->nombre }}</span>
                                <span class="text-[10px] text-zinc-400">${{ number_format($p->precio, 2) }} &bull;
                                    <strong class="{{ $p->stock <= 5 ? 'text-red-400' : 'text-emerald-400' }}">{{ $p->stock }} disponibles</strong>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            <button type="button" onclick="openEditProducto({{ $p->id }}, '{{ addslashes($p->nombre) }}', '{{ addslashes($p->descripcion ?? '') }}', {{ $p->precio }}, {{ $p->stock }})" class="px-2 py-1 rounded bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-[10px] font-bold">
                                Editar
                            </button>
                            <form action="{{ route('superadmin.productos.destroy', $p->id) }}" method="POST" onsubmit="return confirm('¿Eliminar producto {{ $p->nombre }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2 py-1 rounded bg-red-600/10 text-red-400 hover:bg-red-600 hover:text-white border border-red-600/30 text-[10px] font-bold">
                                    Baja
                                </button>
                            </form>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edición Barbero -->
<div id="modalBarbero" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-sm font-bold uppercase text-white mb-3">Modificar Datos del Barbero</h3>
        <form id="formEditBarbero" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre Completo</label>
                <input type="text" name="name" id="b_name" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Teléfono</label>
                <input type="tel" name="telefono" id="b_telefono" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Ingresa exactamente 10 dígitos numéricos" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" placeholder="10 dígitos (ej. 3312345678)" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Descripción / Especialidad</label>
                <textarea name="descripcion" id="b_desc" rows="2" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Cambiar Foto (Opcional):</label>
                <input type="file" name="foto" accept="image/*,.webp,.avif,.heic,.heif,.jfif" data-cropper="1:1" class="w-full text-xs text-zinc-400 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-zinc-800 file:text-white">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModals()" class="px-4 py-2 rounded bg-zinc-800 text-xs font-bold uppercase hover:bg-zinc-700">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-xs font-bold uppercase text-white transition">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edición Servicio -->
<div id="modalServicio" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-sm font-bold uppercase text-white mb-3">Modificar Servicio</h3>
        <form id="formEditServicio" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre</label>
                <input type="text" name="nombre" id="s_nombre" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Descripción</label>
                <input type="text" name="descripcion" id="s_desc" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-zinc-400 mb-1">Precio ($)</label>
                    <input type="number" step="0.01" name="precio" id="s_precio" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-400 mb-1">Minutos</label>
                    <input type="number" name="duracion_minutos" id="s_duracion" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Actualizar Imagen (Opcional):</label>
                <input type="file" name="imagen" accept="image/*,.webp,.avif,.heic,.heif,.jfif" data-cropper="16:10" class="w-full text-xs text-zinc-400 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-zinc-800 file:text-white">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModals()" class="px-4 py-2 rounded bg-zinc-800 text-xs font-bold uppercase hover:bg-zinc-700">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-xs font-bold uppercase text-white transition">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edición Producto -->
<div id="modalProducto" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-sm font-bold uppercase text-white mb-3">Modificar Producto & Inventario</h3>
        <form id="formEditProducto" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre</label>
                <input type="text" name="nombre" id="p_nombre" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Descripción</label>
                <input type="text" name="descripcion" id="p_desc" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-zinc-400 mb-1">Precio ($)</label>
                    <input type="number" step="0.01" name="precio" id="p_precio" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-400 mb-1">Stock Disponible</label>
                    <input type="number" name="stock" id="p_stock" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Actualizar Imagen (Opcional):</label>
                <input type="file" name="imagen" accept="image/*,.webp,.avif,.heic,.heif,.jfif" data-cropper="16:10" class="w-full text-xs text-zinc-400 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[10px] file:bg-zinc-800 file:text-white">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModals()" class="px-4 py-2 rounded bg-zinc-800 text-xs font-bold uppercase hover:bg-zinc-700">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-xs font-bold uppercase text-white transition">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditBarbero(id, name, tel, desc) {
        document.getElementById('formEditBarbero').action = '/superadmin/barberos/' + id;
        document.getElementById('b_name').value = name;
        document.getElementById('b_telefono').value = tel;
        document.getElementById('b_desc').value = desc;
        document.getElementById('modalBarbero').classList.remove('hidden');
    }
    function openEditServicio(id, nombre, desc, precio, duracion) {
        document.getElementById('formEditServicio').action = '/superadmin/servicios/' + id;
        document.getElementById('s_nombre').value = nombre;
        document.getElementById('s_desc').value = desc;
        document.getElementById('s_precio').value = precio;
        document.getElementById('s_duracion').value = duracion;
        document.getElementById('modalServicio').classList.remove('hidden');
    }
    function openEditProducto(id, nombre, desc, precio, stock) {
        document.getElementById('formEditProducto').action = '/superadmin/productos/' + id;
        document.getElementById('p_nombre').value = nombre;
        document.getElementById('p_desc').value = desc;
        document.getElementById('p_precio').value = precio;
        document.getElementById('p_stock').value = stock;
        document.getElementById('modalProducto').classList.remove('hidden');
    }
    function closeModals() {
        document.getElementById('modalBarbero').classList.add('hidden');
        document.getElementById('modalServicio').classList.add('hidden');
        document.getElementById('modalProducto').classList.add('hidden');
        document.getElementById('modalWhatsApp').classList.add('hidden');
    }

    let intervalEstadoWhatsApp = null;

    function abrirModalWhatsAppBarberia() {
        document.getElementById('modalWhatsApp').classList.remove('hidden');
        document.getElementById('qr_loading').classList.remove('hidden');
        document.getElementById('qr_img_container').classList.add('hidden');
        document.getElementById('qr_connected_container').classList.add('hidden');
        document.getElementById('qr_config_container').classList.add('hidden');

        fetch("{{ route('superadmin.whatsapp.qr') }}")
            .then(res => res.json())
            .then(data => {
                document.getElementById('qr_loading').classList.add('hidden');
                if (data.status === 'conectado') {
                    document.getElementById('qr_connected_container').classList.remove('hidden');
                } else if (data.qrcode) {
                    document.getElementById('qr_img').src = data.qrcode;
                    document.getElementById('qr_img_container').classList.remove('hidden');
                    iniciarPollingWhatsApp();
                } else if (data.is_unauthorized) {
                    document.getElementById('qr_config_container').classList.remove('hidden');
                    document.getElementById('config_error_msg').innerText = data.message || 'API Key de Railway no autorizada.';
                    document.getElementById('config_error_msg').classList.remove('hidden');
                } else {
                    document.getElementById('qr_config_container').classList.remove('hidden');
                    document.getElementById('config_error_msg').innerText = data.message || 'Error al conectar con Evolution API.';
                    document.getElementById('config_error_msg').classList.remove('hidden');
                }
            })
            .catch(err => {
                document.getElementById('qr_loading').classList.add('hidden');
                document.getElementById('qr_config_container').classList.remove('hidden');
                document.getElementById('config_error_msg').innerText = 'No se pudo contactar con el servidor. Verifica la URL y API Key.';
                document.getElementById('config_error_msg').classList.remove('hidden');
            });
    }

    function toggleWhatsAppConfig() {
        const cfg = document.getElementById('qr_config_container');
        if (cfg.classList.contains('hidden')) {
            cfg.classList.remove('hidden');
        } else {
            cfg.classList.add('hidden');
        }
    }

    function guardarConfiguracionWhatsApp() {
        const url = document.getElementById('cfg_whatsapp_url').value.trim();
        const apiKey = document.getElementById('cfg_whatsapp_key').value.trim();
        const btn = document.getElementById('btn_guardar_cfg');
        const statusSpan = document.getElementById('cfg_save_status');

        if (!url || !apiKey) {
            alert('Por favor introduce la URL y la API Key de Railway');
            return;
        }

        btn.disabled = true;
        btn.innerText = 'Verificando...';
        statusSpan.innerText = '';

        fetch("{{ route('superadmin.whatsapp.configurar') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ url: url, apiKey: apiKey })
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerText = 'Guardar y Conectar';
            if (data.success) {
                statusSpan.innerHTML = '<span class="text-green-400 text-xs font-semibold">¡Verificado con éxito! Generando QR...</span>';
                setTimeout(() => {
                    document.getElementById('qr_config_container').classList.add('hidden');
                    abrirModalWhatsAppBarberia();
                }, 1000);
            } else {
                statusSpan.className = 'text-red-400 text-xs font-semibold';
                statusSpan.textContent = data.message || 'Error al validar credenciales';
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerText = 'Guardar y Conectar';
            statusSpan.innerHTML = '<span class="text-red-400 text-xs font-semibold">Error de red al intentar guardar</span>';
        });
    }

    function iniciarPollingWhatsApp() {
        if (intervalEstadoWhatsApp) clearInterval(intervalEstadoWhatsApp);
        intervalEstadoWhatsApp = setInterval(() => {
            fetch("{{ route('superadmin.whatsapp.estado') }}")
                .then(r => r.json())
                .then(d => {
                    if (d.status === 'conectado') {
                        clearInterval(intervalEstadoWhatsApp);
                        document.getElementById('qr_img_container').classList.add('hidden');
                        document.getElementById('qr_connected_container').classList.remove('hidden');
                    }
                });
        }, 3000);
    }

    function desconectarWhatsApp() {
        if (!confirm('¿Seguro que deseas desconectar el WhatsApp oficial de esta barbería?')) return;
        fetch("{{ route('superadmin.whatsapp.desconectar') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        }).then(() => {
            abrirModalWhatsAppBarberia();
        });
    }
</script>

<!-- Modal Conectar WhatsApp Barbería Oficial -->
<div id="modalWhatsApp" class="fixed inset-0 bg-black/80 flex items-center justify-center p-4 z-50 hidden backdrop-blur-sm">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-lg w-full p-6 text-center space-y-4">
        <div class="flex justify-between items-center border-b border-zinc-800 pb-3">
            <h3 class="text-base font-bold text-white uppercase flex items-center gap-2">
                <span class="text-green-500">📱</span> WhatsApp Oficial de la Barbería
            </h3>
            <button onclick="closeModals()" class="text-zinc-500 hover:text-white text-lg font-bold">✕</button>
        </div>

        <p class="text-xs text-zinc-400 text-left">
            Escanea este código QR desde el WhatsApp de tu negocio. Al conectarlo, responderá a los clientes que te escriban con tu enlace para agendar y les enviará confirmaciones y recordatorios automáticos.
        </p>

        <div id="qr_loading" class="py-12 flex flex-col items-center justify-center space-y-2">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-500"></div>
            <span class="text-xs text-zinc-400">Generando instancia y código QR...</span>
        </div>

        <div id="qr_img_container" class="hidden flex flex-col items-center justify-center py-2 space-y-3">
            <div class="p-3 bg-white rounded-xl shadow-xl inline-block">
                <img id="qr_img" src="" alt="Código QR WhatsApp" class="h-56 w-56 object-contain">
            </div>
            <p class="text-[11px] text-zinc-500">Abre WhatsApp en tu teléfono > Dispositivos vinculados > Vincular un dispositivo</p>
        </div>

        <div id="qr_connected_container" class="hidden py-6 space-y-3">
            <div class="h-16 w-16 mx-auto rounded-full bg-green-950/60 border border-green-600 flex items-center justify-center text-3xl">
                ✅
            </div>
            <strong class="text-white text-sm block">¡WhatsApp Oficial Conectado con Éxito!</strong>
            <p class="text-xs text-zinc-400">Tu barbería ya está lista para enviar confirmaciones, enlaces del chatbot y recordatorios.</p>
            <button onclick="desconectarWhatsApp()" class="px-4 py-2 rounded-lg bg-red-600/20 hover:bg-red-600/30 text-red-400 border border-red-600/40 text-xs font-bold uppercase transition">
                Desconectar este número
            </button>
        </div>

        <!-- Sección de configuración de API Key de Railway / Evolution API -->
        <div id="qr_config_container" class="hidden text-left bg-zinc-950/80 border border-zinc-800 rounded-xl p-4 space-y-3">
            <div id="config_error_msg" class="hidden text-xs text-red-400 bg-red-950/40 border border-red-800/60 rounded-lg p-2.5"></div>
            <div>
                <label class="text-[11px] font-semibold text-zinc-300 block mb-1">URL Servidor Evolution API:</label>
                <input id="cfg_whatsapp_url" type="text" value="{{ env('WHATSAPP_API_URL', '') }}" placeholder="https://tu-evolution-api.up.railway.app" class="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-red-600">
            </div>
            <div>
                <label class="text-[11px] font-semibold text-zinc-300 block mb-1">
                    API Key Global de Railway (<span class="text-zinc-500">AUTHENTICATION_API_KEY</span>):
                </label>
                <input id="cfg_whatsapp_key" type="password" value="{{ env('WHATSAPP_API_KEY', '') }}" placeholder="Pega aquí la AUTHENTICATION_API_KEY de tu Railway" class="w-full bg-zinc-900 border border-zinc-800 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-red-600">
                <span class="text-[10px] text-zinc-500 mt-1 block">
                    📍 La encuentras en tu proyecto de Railway &gt; Servicio Evolution API &gt; Pestaña <strong>Variables</strong>.
                </span>
            </div>
            <div class="flex items-center justify-between pt-2">
                <span id="cfg_save_status"></span>
                <button id="btn_guardar_cfg" onclick="guardarConfiguracionWhatsApp()" class="px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold uppercase transition shadow-lg shadow-blue-900/30">
                    Guardar y Conectar
                </button>
            </div>
        </div>

        <div class="pt-2 border-t border-zinc-800/80 flex justify-between items-center text-[11px] text-zinc-500">
            <span>Instancia Multi-inquilino</span>
            <button onclick="toggleWhatsAppConfig()" class="text-zinc-400 hover:text-white underline">
                ⚙️ Configurar Servidor / API Key
            </button>
        </div>
    </div>
</div>

<!-- Modal Ajustar / Encuadrar Imagen (Canvas interactivo) -->
<div id="modalAjustarImagen" class="fixed inset-0 bg-black/90 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-zinc-800 pb-3">
            <div>
                <h3 class="text-sm font-black uppercase text-white">Ajustar Encuadre de Imagen</h3>
                <p class="text-[11px] text-zinc-400">Arrastra la imagen para acomodarla y usa el zoom para enfocar.</p>
            </div>
            <button type="button" onclick="cerrarCropper()" class="text-zinc-400 hover:text-white text-lg font-bold">✕</button>
        </div>

        <div class="flex justify-center">
            <canvas id="cropperCanvas" width="480" height="300" class="rounded-xl border-2 border-red-600/70 bg-black cursor-grab active:cursor-grabbing max-w-full touch-none"></canvas>
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between text-xs text-zinc-300">
                <label for="cropperZoom" class="font-bold">Zoom (alejar / acercar)</label>
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="stepCropperZoom(-0.1)" class="w-6 h-6 rounded bg-zinc-800 hover:bg-zinc-700 text-white font-bold flex items-center justify-center">−</button>
                    <span id="cropperZoomLabel" class="font-mono text-zinc-300 w-12 text-center">100%</span>
                    <button type="button" onclick="stepCropperZoom(0.1)" class="w-6 h-6 rounded bg-zinc-800 hover:bg-zinc-700 text-white font-bold flex items-center justify-center">+</button>
                </div>
            </div>
            <input id="cropperZoom" type="range" min="0.3" max="3" step="0.02" value="1" class="w-full accent-red-600">
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px]">
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="fitCropperContain()" class="px-2.5 py-1 rounded bg-zinc-800 hover:bg-zinc-700 text-zinc-200 font-semibold transition">Encajar completa</button>
                    <button type="button" onclick="resetCropper()" class="px-2.5 py-1 rounded bg-zinc-800 hover:bg-zinc-700 text-zinc-200 font-semibold transition">Llenar marco</button>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-zinc-400">Fondo:</span>
                    <button type="button" id="btnBgDark" onclick="setCropperBg('#09090b')" class="px-2 py-1 rounded bg-zinc-950 border border-red-600 text-white font-semibold">Oscuro</button>
                    <button type="button" id="btnBgWhite" onclick="setCropperBg('#ffffff')" class="px-2 py-1 rounded bg-white border border-zinc-700 text-zinc-900 font-semibold">Blanco</button>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-zinc-800">
            <button type="button" onclick="cerrarCropper()" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-xs font-bold uppercase text-zinc-300 transition">
                Usar sin recorte
            </button>
            <button type="button" onclick="aplicarCropper()" class="px-5 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-xs font-black uppercase text-white shadow-lg shadow-blue-700/20 transition">
                Aplicar Ajuste
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('modalAjustarImagen');
        const canvas = document.getElementById('cropperCanvas');
        const ctx = canvas.getContext('2d');
        const zoomInput = document.getElementById('cropperZoom');
        const zoomLabel = document.getElementById('cropperZoomLabel');
        const btnBgDark = document.getElementById('btnBgDark');
        const btnBgWhite = document.getElementById('btnBgWhite');

        let activeInput = null;
        let activeFileName = 'imagen.jpg';
        let img = new Image();
        let baseScale = 1;
        let zoom = 1;
        let offsetX = 0;
        let offsetY = 0;
        let bgColor = '#09090b';
        let isDragging = false;
        let dragStartX = 0;
        let dragStartY = 0;
        let outW = 800;
        let outH = 500;

        function configurarProporcion(ratio) {
            if (ratio === '1:1') {
                canvas.width = 340;
                canvas.height = 340;
                outW = 600;
                outH = 600;
            } else {
                canvas.width = 480;
                canvas.height = 300;
                outW = 800;
                outH = 500;
            }
        }

        function limitarOffsets() {
            const drawW = img.width * baseScale * zoom;
            const drawH = img.height * baseScale * zoom;
            const maxX = Math.max(canvas.width * 0.45, Math.abs(drawW - canvas.width) / 2);
            const maxY = Math.max(canvas.height * 0.45, Math.abs(drawH - canvas.height) / 2);
            offsetX = Math.max(-maxX, Math.min(maxX, offsetX));
            offsetY = Math.max(-maxY, Math.min(maxY, offsetY));
        }

        function dibujar() {
            if (!img.width) return;
            limitarOffsets();
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = bgColor;
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            const drawW = img.width * baseScale * zoom;
            const drawH = img.height * baseScale * zoom;
            const x = (canvas.width - drawW) / 2 + offsetX;
            const y = (canvas.height - drawH) / 2 + offsetY;
            ctx.drawImage(img, x, y, drawW, drawH);
        }

        function aplicarZoomValor(nuevoZoom) {
            zoom = Math.max(0.3, Math.min(3, nuevoZoom));
            zoomInput.value = zoom.toFixed(2);
            zoomLabel.textContent = Math.round(zoom * 100) + '%';
            dibujar();
        }

        window.stepCropperZoom = function (delta) {
            aplicarZoomValor(zoom + delta);
        };

        window.setCropperBg = function (color) {
            bgColor = color;
            btnBgDark.classList.toggle('border-red-600', color === '#09090b');
            btnBgDark.classList.toggle('border-zinc-700', color !== '#09090b');
            btnBgWhite.classList.toggle('border-red-600', color === '#ffffff');
            btnBgWhite.classList.toggle('border-zinc-700', color !== '#ffffff');
            dibujar();
        };

        window.fitCropperContain = function () {
            if (!img.width) return;
            const containScale = Math.min(canvas.width / img.width, canvas.height / img.height);
            offsetX = 0;
            offsetY = 0;
            aplicarZoomValor(containScale / baseScale);
        };

        window.resetCropper = function () {
            offsetX = 0;
            offsetY = 0;
            aplicarZoomValor(1);
        };

        window.cerrarCropper = function () {
            modal.classList.add('hidden');
            activeInput = null;
        };

        window.aplicarCropper = function () {
            if (!activeInput || !img.width) {
                cerrarCropper();
                return;
            }
            const outCanvas = document.createElement('canvas');
            outCanvas.width = outW;
            outCanvas.height = outH;
            const outCtx = outCanvas.getContext('2d');
            const scaleRatio = outW / canvas.width;

            outCtx.fillStyle = bgColor;
            outCtx.fillRect(0, 0, outW, outH);

            const drawW = img.width * baseScale * zoom * scaleRatio;
            const drawH = img.height * baseScale * zoom * scaleRatio;
            const x = (outW - drawW) / 2 + offsetX * scaleRatio;
            const y = (outH - drawH) / 2 + offsetY * scaleRatio;
            outCtx.drawImage(img, x, y, drawW, drawH);

            outCanvas.toBlob(function (blob) {
                if (!blob) return cerrarCropper();
                const safeName = activeFileName.replace(/\.[^.]+$/, '') + '.jpg';
                const file = new File([blob], safeName, { type: 'image/jpeg', lastModified: Date.now() });
                const dt = new DataTransfer();
                dt.items.add(file);
                activeInput.dataset.cropApplied = '1';
                activeInput.files = dt.files;

                let preview = activeInput.parentElement.querySelector('.cropper-preview');
                if (!preview) {
                    preview = document.createElement('img');
                    preview.className = 'cropper-preview mt-2 h-16 rounded-lg border border-red-600/60 object-cover';
                    activeInput.parentElement.appendChild(preview);
                }
                preview.src = URL.createObjectURL(blob);
                cerrarCropper();
            }, 'image/jpeg', 0.9);
        };

        zoomInput.addEventListener('input', function () {
            aplicarZoomValor(parseFloat(this.value));
        });

        canvas.addEventListener('wheel', function (e) {
            e.preventDefault();
            aplicarZoomValor(zoom + (e.deltaY < 0 ? 0.08 : -0.08));
        }, { passive: false });

        function pointerPos(e) {
            const rect = canvas.getBoundingClientRect();
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return {
                x: (clientX - rect.left) * (canvas.width / rect.width),
                y: (clientY - rect.top) * (canvas.height / rect.height),
            };
        }

        canvas.addEventListener('mousedown', (e) => {
            isDragging = true;
            const p = pointerPos(e);
            dragStartX = p.x - offsetX;
            dragStartY = p.y - offsetY;
        });
        canvas.addEventListener('touchstart', (e) => {
            isDragging = true;
            const p = pointerPos(e);
            dragStartX = p.x - offsetX;
            dragStartY = p.y - offsetY;
        }, { passive: true });

        window.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            const p = pointerPos(e);
            offsetX = p.x - dragStartX;
            offsetY = p.y - dragStartY;
            dibujar();
        });
        window.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            const p = pointerPos(e);
            offsetX = p.x - dragStartX;
            offsetY = p.y - dragStartY;
            dibujar();
        }, { passive: true });

        window.addEventListener('mouseup', () => { isDragging = false; });
        window.addEventListener('touchend', () => { isDragging = false; });

        document.querySelectorAll('input[type="file"][data-cropper]').forEach(function (input) {
            input.addEventListener('change', function () {
                if (this.dataset.cropApplied === '1') {
                    this.dataset.cropApplied = '0';
                    return;
                }
                const file = this.files && this.files[0];
                const esImagen = file && (
                    (file.type && file.type.startsWith('image/')) ||
                    /\.(jpe?g|png|webp|gif|bmp|avif|jfif|svg|ico|tiff?)$/i.test(file.name || '')
                );
                if (!esImagen) return;

                activeInput = this;
                activeFileName = file.name || 'imagen.jpg';
                configurarProporcion(this.dataset.cropper || '16:10');

                const reader = new FileReader();
                reader.onload = function (ev) {
                    img = new Image();
                    img.onload = function () {
                        if (!img.width || !img.height) return;
                        baseScale = Math.max(canvas.width / img.width, canvas.height / img.height);
                        resetCropper();
                        modal.classList.remove('hidden');
                    };
                    img.onerror = function () {
                        // Si el navegador no soporta previsualizar este formato (ej. HEIC), se sube directo sin recorte
                        activeInput = null;
                    };
                    img.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            });
        });
    })();
</script>
@endsection
