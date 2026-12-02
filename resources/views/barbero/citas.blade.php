@extends('layouts.app')

@section('content')
<div class="space-y-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-black uppercase text-white">Mi Agenda y Portafolio ({{ $user->name }})</h1>
            <p class="text-xs text-zinc-400">Gestiona tus citas asignadas, bloques horarios disponibles y galería de trabajos.</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="abrirModalWhatsAppBarbero()" class="px-4 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white font-bold text-xs uppercase tracking-wider transition shadow-lg shadow-green-600/20 flex items-center gap-1.5">
                <span>📱</span> Conectar mi WhatsApp Personal
            </button>
            <a href="{{ url()->previous() }}" class="px-4 py-2 rounded bg-zinc-800 text-xs font-bold uppercase">Volver</a>
        </div>
    </div>

    <!-- Foto de Perfil / Logo Personal del Barbero -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
        <h2 class="text-lg font-bold uppercase text-accent mb-4">Mi Foto de Perfil / Logo Personal de Barbero</h2>
        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div class="flex-shrink-0 text-center">
                @if($user->foto)
                    <img src="{{ asset($user->foto) }}" alt="{{ $user->name }}" class="h-24 w-24 rounded-full object-cover border-4 border-red-600 shadow-xl mx-auto">
                    <span class="inline-block mt-2 px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-950 text-emerald-400 border border-emerald-800">Foto Activa</span>
                @else
                    <div class="h-24 w-24 rounded-full bg-zinc-950 border-4 border-dashed border-zinc-700 flex flex-col items-center justify-center font-black text-2xl text-red-500 shadow-inner mx-auto">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <span class="inline-block mt-2 px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-zinc-950 text-zinc-400 border border-zinc-800">Sin Foto Subida</span>
                @endif
            </div>

            <div class="flex-1 w-full space-y-3">
                <p class="text-xs text-zinc-300 leading-relaxed">
                    Esta es tu <strong>foto o logotipo personal de barbero</strong>. Al subirla o cambiarla, el <strong>Superadmin</strong> podrá verla inmediatamente en su lista de personal y todos los <strong>clientes</strong> la verán en la página de inicio, al reservar citas contigo y en el historial de servicios.
                </p>
                <form action="{{ route('barbero.foto.update') }}" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @csrf
                    <input type="file" name="foto" required accept="image/*,.webp,.avif,.heic,.heif,.jfif" class="text-xs text-zinc-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-700 file:text-white hover:file:bg-blue-800 cursor-pointer">
                    <button type="submit" class="px-5 py-2 rounded-lg btn-accent text-xs font-bold uppercase tracking-wider whitespace-nowrap">
                        Actualizar Mi Foto
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Registro Rápido: Cliente que llegó directo a la Barbería -->
    <div class="bg-zinc-900 border border-red-900/40 rounded-xl p-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-3">
            <div>
                <h2 class="text-lg font-bold uppercase text-white flex items-center gap-2">
                    <span class="text-red-500">💈</span> Llegó un Cliente sin Cita al Local (Ocupar Turno de Inmediato)
                </h2>
                <p class="text-xs text-zinc-400">
                    Si un cliente llega a tu silla en este momento, regístralo aquí. El sistema bloqueará de inmediato esa hora y servicio para que los clientes web no puedan agendar encima de ti.
                </p>
            </div>
        </div>

        <form action="{{ route('barbero.citas.presencial') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Nombre del Cliente</label>
                <input type="text" name="cliente_nombre" required placeholder="Ej. Juan Pérez (Presencial)"
                    class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700 text-xs text-white">
            </div>
            <div>
                <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Servicio a Realizar</label>
                <select name="servicio_id" required class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700 text-xs text-white">
                    @foreach($serviciosBarberia as $s)
                        <option value="{{ $s->id }}">{{ $s->nombre }} ({{ $s->duracion_minutos }} min)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Hora de Inicio</label>
                <input type="time" name="hora_inicio" required value="{{ now()->format('H:i') }}"
                    class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700 text-xs text-white">
            </div>
            <div>
                <button type="submit" class="w-full py-2.5 rounded-lg btn-accent text-xs font-black uppercase tracking-wider shadow">
                    Bloquear Turno Ahora
                </button>
            </div>
        </form>
    </div>

    <!-- Citas Asignadas -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6 overflow-x-auto">
        <h2 class="text-lg font-bold uppercase text-accent mb-4">Citas Programadas</h2>
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-950 text-xs uppercase text-zinc-400">
                <tr>
                    <th class="p-3">Fecha y Hora</th>
                    <th class="p-3">Cliente</th>
                    <th class="p-3">Servicio</th>
                    <th class="p-3">Estado</th>
                    <th class="p-3 text-right">Cambiar Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse($citas as $c)
                <tr>
                    <td class="p-3 font-mono text-xs">{{ $c->fecha }} | {{ substr($c->hora_inicio, 0, 5) }} - {{ substr($c->hora_fin, 0, 5) }}</td>
                    <td class="p-3 font-bold">{{ $c->cliente->name }} <span class="block text-xs text-zinc-400">{{ $c->cliente->telefono }}</span></td>
                    <td class="p-3">{{ $c->servicio->nombre }} (${{ $c->servicio->precio }})</td>
                    <td class="p-3"><span class="px-2 py-1 rounded bg-zinc-800 text-xs uppercase font-bold">{{ $c->estado }}</span></td>
                    <td class="p-3 text-right">
                        @if(in_array($c->estado, ['completada', 'cancelada']))
                            <span class="text-xs text-zinc-500 font-semibold italic">Finalizada</span>
                        @else
                        <form action="{{ route('barbero.citas.estado', $c->id) }}" method="POST" class="inline-flex gap-1">
                            @csrf
                            <select name="estado" class="bg-zinc-950 border border-zinc-700 rounded px-2 py-1 text-xs text-white">
                                <option value="pendiente" @selected($c->estado=='pendiente')>Pendiente</option>
                                <option value="confirmada" @selected($c->estado=='confirmada')>Confirmada</option>
                                <option value="en_proceso" @selected($c->estado=='en_proceso')>En Proceso</option>
                                <option value="completada" @selected($c->estado=='completada')>Completada</option>
                                <option value="cancelada" @selected($c->estado=='cancelada')>Cancelada</option>
                            </select>
                            <button class="px-3 py-1 rounded bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold transition">OK</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="p-4 text-center text-zinc-500">No tienes citas registradas todavía.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- 1. Configuración de Horario Semanal (Lunes a Domingo) -->
    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6 mb-8">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-4">
            <div>
                <h2 class="text-lg font-bold uppercase text-white flex items-center gap-2">
                    <span class="text-red-500">🗓️</span> Mi Horario Semanal de Trabajo
                </h2>
                <p class="text-xs text-zinc-400">
                    Configura tus horas fijas de lunes a domingo. Marca los días que trabajas y desmarca los que descanses. Ya no tienes que abrir turnos diarios manualmente.
                </p>
            </div>
        </div>

        <form action="{{ route('barbero.horarios.semanales') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 mb-4">
                @php
                    $diasMap = [
                        1 => 'Lunes',
                        2 => 'Martes',
                        3 => 'Miércoles',
                        4 => 'Jueves',
                        5 => 'Viernes',
                        6 => 'Sábado',
                        0 => 'Domingo',
                    ];
                @endphp

                @foreach($diasMap as $numDia => $nombreDia)
                    @php
                        $hs = $horariosSemanales->firstWhere('dia_semana', $numDia);
                        $activo = $hs ? $hs->es_laborable : ($numDia !== 0);
                        $ini = $hs ? substr($hs->hora_inicio, 0, 5) : '10:00';
                        $fin = $hs ? substr($hs->hora_fin, 0, 5) : '20:00';
                    @endphp
                    <div class="p-3 rounded-xl border bg-zinc-950 {{ $activo ? 'border-zinc-700' : 'border-zinc-800/80 opacity-75' }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-black uppercase tracking-wider {{ $activo ? 'text-white' : 'text-zinc-500 line-through' }}">
                                    {{ $nombreDia }}
                                </span>
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="dias[{{ $numDia }}][activo]" value="1" {{ $activo ? 'checked' : '' }}
                                        onchange="this.closest('div.rounded-xl').classList.toggle('opacity-75', !this.checked)"
                                        class="rounded bg-zinc-900 border-zinc-700 accent-blue-600 text-blue-600 focus:ring-0">
                                </label>
                            </div>
                            <div class="space-y-1.5">
                                <div>
                                    <span class="text-[10px] uppercase text-zinc-300 block font-semibold">Entrada</span>
                                    <input type="time" name="dias[{{ $numDia }}][hora_inicio]" value="{{ $ini }}"
                                        class="w-full px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs text-white">
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase text-zinc-300 block font-semibold">Salida</span>
                                    <input type="time" name="dias[{{ $numDia }}][hora_fin]" value="{{ $fin }}"
                                        class="w-full px-2 py-1 rounded bg-zinc-900 border border-zinc-700 text-xs text-white">
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-lg btn-accent text-xs font-black uppercase tracking-wider shadow">
                    Guardar Horario Semanal
                </button>
            </div>
        </form>
    </div>

    <!-- 2. Días de Descanso y Bloqueos de Horas -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Desactivar Día o Rango de Horas -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
            <h2 class="text-lg font-bold uppercase text-white mb-2 flex items-center gap-2">
                <span class="text-yellow-500">⏸️</span> Desactivar Día u Horas Específicas
            </h2>
            <p class="text-xs text-zinc-400 mb-4">
                Si un día específico no vas a trabajar o requieres ausentarte ciertas horas (ej. 1:00 PM a 3:00 PM), regístralo aquí y el sistema bloqueará esos turnos automáticamente para los clientes.
            </p>

            <form action="{{ route('barbero.bloqueos.store') }}" method="POST" class="space-y-3 mb-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Fecha a Bloquear</label>
                        <input type="date" name="fecha" required min="{{ now()->toDateString() }}"
                            class="w-full px-3 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs text-white">
                    </div>
                    <div>
                        <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Tipo de Bloqueo</label>
                        <select name="tipo_bloqueo" id="tipo_bloqueo" required onchange="toggleHorasBloqueo()"
                            class="w-full px-3 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs text-white">
                            <option value="dia_completo">Descanso Todo el Día</option>
                            <option value="horas_especificas">Horas Específicas</option>
                        </select>
                    </div>
                </div>

                <div id="seccion_horas_bloqueo" class="grid grid-cols-2 gap-2 hidden">
                    <div>
                        <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Desde</label>
                        <input type="time" name="hora_inicio" id="bloqueo_hora_inicio"
                            class="w-full px-3 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs text-white">
                    </div>
                    <div>
                        <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Hasta</label>
                        <input type="time" name="hora_fin" id="bloqueo_hora_fin"
                            class="w-full px-3 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs text-white">
                    </div>
                </div>

                <div>
                    <label class="text-[11px] uppercase text-zinc-400 block mb-1 font-bold">Motivo (Opcional)</label>
                    <input type="text" name="motivo" placeholder="Ej. Asunto personal, cita médica..."
                        class="w-full px-3 py-1.5 rounded bg-zinc-950 border border-zinc-700 text-xs text-white">
                </div>

                <button class="w-full py-2.5 rounded-lg btn-accent font-black uppercase tracking-wider text-xs shadow hover:brightness-110 transition">
                    Registrar Bloqueo / Descanso
                </button>
            </form>

            <h3 class="text-xs uppercase font-bold text-zinc-400 mb-2">Próximos Descansos y Bloqueos</h3>
            <ul class="divide-y divide-zinc-800 text-xs max-h-40 overflow-y-auto">
                @forelse($bloqueos as $b)
                <li class="py-2 flex justify-between items-center">
                    <div>
                        <strong class="text-white">{{ $b->fecha->format('d/m/Y') }}</strong>
                        @if(!$b->hora_inicio && !$b->hora_fin)
                            <span class="text-yellow-400 text-[11px] block">Todo el día libre / descanso</span>
                        @else
                            <span class="text-yellow-400 text-[11px] block">
                                {{ substr($b->hora_inicio, 0, 5) }} - {{ substr($b->hora_fin, 0, 5) }}
                            </span>
                        @endif
                        @if($b->motivo)
                            <span class="text-zinc-500 text-[10px] block">{{ $b->motivo }}</span>
                        @endif
                    </div>
                    <form action="{{ route('barbero.bloqueos.destroy', $b->id) }}" method="POST" onsubmit="return confirm('¿Quitar este descanso o bloqueo?')">
                        @csrf @method('DELETE')
                        <button class="text-red-400 hover:text-red-300 text-xs">Quitar</button>
                    </form>
                </li>
                @empty
                <li class="py-2 text-zinc-500 text-center">No tienes descansos extraordinarios programados.</li>
                @endforelse
            </ul>
        </div>

        <!-- Portafolio y Galería -->
        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
            <h2 class="text-lg font-bold uppercase text-white mb-4">Mi Galería de Trabajos</h2>
            <form action="{{ route('barbero.galeria.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 mb-4">
                @csrf
                <input type="file" name="archivo" required accept="image/*,video/mp4,video/quicktime,video/webm,.webp,.avif,.heic,.heif,.jfif" class="w-full text-xs text-zinc-300 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-bold file:bg-blue-700 file:text-white hover:file:bg-blue-800 cursor-pointer">
                <p class="text-[11px] text-zinc-400">Formatos: JPG, PNG, WEBP, AVIF, GIF, HEIC, MP4, MOV, WEBM (Máx. 20 MB)</p>
                <button class="w-full py-2 rounded btn-accent text-xs font-bold uppercase">Subir al Portafolio</button>
            </form>
            <div class="grid grid-cols-3 gap-2 max-h-56 overflow-y-auto">
                @foreach($galeria as $item)
                <div class="relative group border border-zinc-700 rounded overflow-hidden">
                    @if($item->tipo === 'video')
                        <video src="{{ asset($item->archivo) }}" class="w-full h-24 object-cover" controls></video>
                    @else
                        <img src="{{ asset($item->archivo) }}" class="w-full h-24 object-cover">
                    @endif
                    <form action="{{ route('barbero.galeria.destroy', $item->id) }}" method="POST" class="absolute top-1 right-1" onsubmit="return confirm('¿Borrar archivo?')">
                        @csrf @method('DELETE')
                        <button class="bg-red-600 text-white px-1.5 py-0.5 text-[10px] rounded">X</button>
                    </form>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
function toggleHorasBloqueo() {
    const tipo = document.getElementById('tipo_bloqueo').value;
    const seccion = document.getElementById('seccion_horas_bloqueo');
    const ini = document.getElementById('bloqueo_hora_inicio');
    const fin = document.getElementById('bloqueo_hora_fin');

    if (tipo === 'horas_especificas') {
        seccion.classList.remove('hidden');
        ini.required = true;
        fin.required = true;
    } else {
        seccion.classList.add('hidden');
        ini.required = false;
        fin.required = false;
        ini.value = '';
        fin.value = '';
    }
}

let intervalEstadoWhatsAppBarbero = null;

function abrirModalWhatsAppBarbero() {
    document.getElementById('modalWhatsAppBarbero').classList.remove('hidden');
    document.getElementById('qr_loading_barbero').classList.remove('hidden');
    document.getElementById('qr_img_container_barbero').classList.add('hidden');
    document.getElementById('qr_connected_container_barbero').classList.add('hidden');

    fetch("{{ route('barbero.whatsapp.qr') }}")
        .then(res => res.json())
        .then(data => {
            document.getElementById('qr_loading_barbero').classList.add('hidden');
            if (data.status === 'conectado') {
                document.getElementById('qr_connected_container_barbero').classList.remove('hidden');
            } else if (data.qrcode) {
                document.getElementById('qr_img_barbero').src = data.qrcode;
                document.getElementById('qr_img_container_barbero').classList.remove('hidden');
                iniciarPollingWhatsAppBarbero();
            } else {
                alert(data.message || 'Error al obtener código QR');
            }
        })
        .catch(err => {
            document.getElementById('qr_loading_barbero').classList.add('hidden');
            alert('No se pudo conectar con el servidor de WhatsApp');
        });
}

function iniciarPollingWhatsAppBarbero() {
    if (intervalEstadoWhatsAppBarbero) clearInterval(intervalEstadoWhatsAppBarbero);
    intervalEstadoWhatsAppBarbero = setInterval(() => {
        fetch("{{ route('barbero.whatsapp.estado') }}")
            .then(r => r.json())
            .then(d => {
                if (d.status === 'conectado') {
                    clearInterval(intervalEstadoWhatsAppBarbero);
                    document.getElementById('qr_img_container_barbero').classList.add('hidden');
                    document.getElementById('qr_connected_container_barbero').classList.remove('hidden');
                }
            });
    }, 3000);
}

function desconectarWhatsAppBarbero() {
    if (!confirm('¿Seguro que deseas desconectar tu WhatsApp personal?')) return;
    fetch("{{ route('barbero.whatsapp.desconectar') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json'
        }
    }).then(() => {
        abrirModalWhatsAppBarbero();
    });
}
function cerrarModalWhatsAppBarbero() {
    document.getElementById('modalWhatsAppBarbero').classList.add('hidden');
    if (intervalEstadoWhatsAppBarbero) clearInterval(intervalEstadoWhatsAppBarbero);
}
</script>

<!-- Modal Conectar WhatsApp Personal del Barbero -->
<div id="modalWhatsAppBarbero" class="fixed inset-0 bg-black/80 flex items-center justify-center p-4 z-50 hidden backdrop-blur-sm">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 text-center space-y-4">
        <div class="flex justify-between items-center border-b border-zinc-800 pb-3">
            <h3 class="text-base font-bold text-white uppercase flex items-center gap-2">
                <span class="text-green-500">📱</span> Mi WhatsApp Personal
            </h3>
            <button onclick="cerrarModalWhatsAppBarbero()" class="text-zinc-500 hover:text-white text-lg font-bold">✕</button>
        </div>

        <p class="text-xs text-zinc-400">
            Escanea este código QR desde tu WhatsApp personal. Al conectarlo, recibirás las notificaciones de cada nueva cita directamente en tu chat privado.
        </p>

        <div id="qr_loading_barbero" class="py-12 flex flex-col items-center justify-center space-y-2">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-500"></div>
            <span class="text-xs text-zinc-400">Generando tu código QR personal...</span>
        </div>

        <div id="qr_img_container_barbero" class="hidden flex flex-col items-center justify-center py-2 space-y-3">
            <div class="p-3 bg-white rounded-xl shadow-xl inline-block">
                <img id="qr_img_barbero" src="" alt="Código QR WhatsApp" class="h-56 w-56 object-contain">
            </div>
            <p class="text-[11px] text-zinc-500">Abre WhatsApp en tu teléfono > Dispositivos vinculados > Vincular un dispositivo</p>
        </div>

        <div id="qr_connected_container_barbero" class="hidden py-6 space-y-3">
            <div class="h-16 w-16 mx-auto rounded-full bg-green-950/60 border border-green-600 flex items-center justify-center text-3xl">
                ✅
            </div>
            <strong class="text-white text-sm block">¡Tu WhatsApp Personal está Conectado!</strong>
            <p class="text-xs text-zinc-400">Recibirás los avisos y alertas de tus clientes directamente en tu teléfono.</p>
            <button onclick="desconectarWhatsAppBarbero()" class="px-4 py-2 rounded-lg bg-red-600/20 hover:bg-red-600/30 text-red-400 border border-red-600/40 text-xs font-bold uppercase transition">
                Desconectar mi número
            </button>
        </div>
    </div>
</div>
@endsection
