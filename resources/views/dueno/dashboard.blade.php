@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="text-2xl font-black uppercase text-white">Panel del Dueño del Software</h1>
            <p class="text-xs text-zinc-400">Gestión global de barberías inquilinas, control de suscripciones y auditoría de la plataforma SaaS.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-lg bg-red-600/20 border border-red-600/40 text-red-400 font-bold text-xs uppercase tracking-wider">
                Rol: Propietario Master
            </span>
        </div>
    </div>

    <!-- Tarjetas de Métricas Globales -->
    @if(isset($stats))
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Total Barberías</span>
            <p class="text-2xl font-black text-white mt-1">{{ $stats['total_barberias'] }}</p>
        </div>
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Activas</span>
            <p class="text-2xl font-black text-emerald-400 mt-1">{{ $stats['activas'] }}</p>
        </div>
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Suspendidas / Vencidas</span>
            <p class="text-2xl font-black text-red-500 mt-1">{{ $stats['suspendidas'] }}</p>
        </div>
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Barberos Totales</span>
            <p class="text-2xl font-black text-white mt-1">{{ $stats['total_barberos'] }}</p>
        </div>
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Clientes Registrados</span>
            <p class="text-2xl font-black text-white mt-1">{{ $stats['total_clientes'] }}</p>
        </div>
        <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
            <span class="text-[11px] text-zinc-400 uppercase font-semibold block">Citas Globales</span>
            <p class="text-2xl font-black text-red-500 mt-1">{{ $stats['total_citas'] }}</p>
        </div>
    </div>
    @endif

    <!-- Alta de Nueva Barbería + Superadmin -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6 shadow-xl">
        <div class="flex items-center gap-3 mb-4">
            <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>
            <h2 class="text-lg font-bold text-white uppercase tracking-wide">Registrar Nueva Barbería & Superadmin</h2>
        </div>
        <form action="{{ route('dueno.barberias.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre de la Barbería *</label>
                <input type="text" name="nombre" required placeholder="Ej. Urban Style Barber" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Vencimiento de Suscripción *</label>
                <input type="date" name="fecha_vencimiento" value="{{ now()->addMonths(6)->toDateString() }}" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Teléfono de Contacto</label>
                <input type="tel" name="telefono" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Ingresa exactamente 10 dígitos numéricos (ej. 3312345678)" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" placeholder="Ej. 3312345678 (10 dígitos)" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre del Superadmin *</label>
                <input type="text" name="superadmin_name" required placeholder="Ej. Carlos Méndez" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Correo del Superadmin *</label>
                <input type="email" name="superadmin_email" required placeholder="admin@barberia.com" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Contraseña Inicial *</label>
                <input type="password" name="superadmin_password" required minlength="6" maxlength="10" placeholder="6 a 10 caracteres" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div class="md:col-span-3 pt-2">
                <button type="submit" class="px-6 py-2.5 rounded bg-blue-700 hover:bg-blue-800 font-bold text-xs uppercase tracking-wider text-white transition shadow-lg shadow-blue-700/30">
                    Crear Barbería y Generar Código Automático
                </button>
            </div>
        </form>
    </div>

    <!-- Tabla de Barberías Inquilinas -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden shadow-xl">
        <div class="p-5 border-b border-zinc-800 flex justify-between items-center">
            <h2 class="font-bold text-white uppercase text-sm tracking-wide">Directorio de Barberías Inquilinas (Tenants)</h2>
            <span class="text-xs text-zinc-400 font-mono">{{ $barberias->count() }} establecimientos registrados</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-950 text-zinc-400 uppercase text-[11px] tracking-wider border-b border-zinc-800">
                    <tr>
                        <th class="p-4">Barbería</th>
                        <th class="p-4">Código Inquilino</th>
                        <th class="p-4">Superadmin</th>
                        <th class="p-4">Clientes / Barberos</th>
                        <th class="p-4">Suscripción</th>
                        <th class="p-4">Estado</th>
                        <th class="p-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800 text-xs">
                    @forelse($barberias as $b)
                    <tr class="hover:bg-zinc-800/40 transition">
                        <td class="p-4 font-bold text-white">
                            {{ $b->nombre }}
                            @if($b->telefono)
                                <span class="block text-[11px] text-zinc-500 font-normal">Tel: {{ $b->telefono }}</span>
                            @endif
                        </td>
                        <td class="p-4">
                            <span class="px-2.5 py-1 rounded bg-zinc-950 border border-zinc-800 font-mono text-amber-400 font-bold">
                                {{ $b->codigo_invitacion }}
                            </span>
                        </td>
                        <td class="p-4 text-zinc-300">
                            {{ $b->users->first()->email ?? 'Sin admin' }}
                        </td>
                        <td class="p-4 text-zinc-300">
                            <span class="text-white font-bold">{{ $b->clientes_count ?? 0 }}</span> clientes &bull;
                            <span class="text-white font-bold">{{ $b->barberos_count ?? 0 }}</span> barberos
                        </td>
                        <td class="p-4">
                            <span class="block text-zinc-300 font-semibold">{{ $b->fecha_vencimiento?->format('d/m/Y') ?? 'Sin fecha' }}</span>
                            @php
                                $dias = $b->fecha_vencimiento ? (int)now()->startOfDay()->diffInDays($b->fecha_vencimiento, false) : 0;
                            @endphp
                            @if($dias > 0)
                                <span class="text-[10px] text-zinc-500">Restan {{ $dias }} días</span>
                            @else
                                <span class="text-[10px] text-red-500 font-bold">Vencida hace {{ abs($dias) }} días</span>
                            @endif
                        </td>
                        <td class="p-4">
                            <span class="px-2.5 py-1 rounded text-[11px] font-bold uppercase {{ $b->estaActiva() ? 'bg-emerald-950/80 text-emerald-400 border border-emerald-800/50' : 'bg-red-950/80 text-red-400 border border-red-800/50' }}">
                                {{ $b->estaActiva() ? 'Activa' : 'Suspendida' }}
                            </span>
                        </td>
                        <td class="p-4 text-right space-x-1 whitespace-nowrap">
                            <!-- Toggle Estado -->
                            <form action="{{ route('dueno.barberias.estado', $b->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded text-xs font-semibold border transition {{ $b->estado === 'activa' ? 'bg-amber-600/10 text-amber-400 border-amber-600/30 hover:bg-amber-600/20' : 'bg-emerald-600/10 text-emerald-400 border-emerald-600/30 hover:bg-emerald-600/20' }}">
                                    {{ $b->estado === 'activa' ? 'Suspender' : 'Reactivar' }}
                                </button>
                            </form>

                            <!-- Botón Editar Suscripción Inline -->
                            <button type="button" onclick="openEditModal({{ $b->id }}, '{{ addslashes($b->nombre) }}', '{{ $b->fecha_vencimiento?->toDateString() }}', '{{ $b->estado }}')" class="px-2.5 py-1 rounded bg-zinc-800 text-zinc-200 hover:bg-zinc-700 text-xs font-semibold border border-zinc-700">
                                Editar
                            </button>

                            <!-- Eliminación con Confirmación -->
                            <form action="{{ route('dueno.barberias.destroy', $b->id) }}" method="POST" class="inline"
                                  onsubmit="return confirm('¿Confirmas la baja lógica de la barbería {{ $b->nombre }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded bg-red-600/10 text-red-400 border border-red-600/30 hover:bg-red-600 hover:text-white text-xs font-semibold transition">
                                    Eliminar
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-zinc-500">No hay barberías registradas en la plataforma.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal de Edición de Barbería / Suscripción -->
<div id="editModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold uppercase text-white mb-4">Editar Datos & Suscripción</h3>
        <form id="editForm" method="POST" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Nombre</label>
                <input type="text" name="nombre" id="edit_nombre" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Fecha de Vencimiento</label>
                <input type="date" name="fecha_vencimiento" id="edit_vencimiento" required class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-400 mb-1">Estado</label>
                <select name="estado" id="edit_estado" class="w-full px-3 py-2 rounded bg-zinc-950 border border-zinc-700 text-white focus:border-red-600 focus:outline-none">
                    <option value="activa">Activa</option>
                    <option value="suspendida">Suspendida</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded bg-zinc-800 text-xs font-bold uppercase hover:bg-zinc-700">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-xs font-bold uppercase text-white transition">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(id, nombre, vencimiento, estado) {
        document.getElementById('editForm').action = '/dueno/barberias/' + id;
        document.getElementById('edit_nombre').value = nombre;
        document.getElementById('edit_vencimiento').value = vencimiento;
        document.getElementById('edit_estado').value = estado;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }
</script>
@endsection
