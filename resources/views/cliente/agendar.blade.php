@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto bg-[#1F1F1F] border border-zinc-800 rounded-3xl p-6 sm:p-8 shadow-2xl">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-6 border-b border-zinc-800">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-red-600/20 text-red-400 text-[11px] font-bold uppercase tracking-wider font-heading mb-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                BarberGo GDL &bull; Citas en Línea
            </div>
            <h1 class="text-2xl sm:text-3xl font-black uppercase text-white font-heading">Agendar Tu Cita</h1>
            <p class="text-xs text-zinc-400 font-sans mt-0.5">Elige a tu barbero y servicio; los bloques se calculan en vivo sin esperas.</p>
        </div>
        <a href="{{ route('cliente.inicio') }}" class="px-3.5 py-1.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-xs uppercase font-bold text-zinc-300 font-heading transition">
            &larr; Volver
        </a>
    </div>

    @if($errors->any())
        <div class="p-3 mb-5 rounded-xl bg-red-950/70 border border-red-700 text-red-200 text-xs">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(isset($citaActiva) && $citaActiva)
        <div class="p-4 mb-6 rounded-2xl bg-amber-950/40 border border-amber-600/50 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <strong class="text-amber-400 text-sm block font-bold font-heading flex items-center gap-1.5">
                    <span>⚠️</span> Cita Activa en Curso
                </strong>
                <p class="text-xs text-zinc-300 mt-1">
                    Ya tienes reservado: <strong class="text-white">{{ $citaActiva->servicio->nombre }}</strong> con {{ $citaActiva->barbero->name }} el <strong class="text-white">{{ $citaActiva->fecha }}</strong> a las <strong class="text-white">{{ substr($citaActiva->hora_inicio, 0, 5) }} hrs</strong>.
                </p>
                <p class="text-[11px] text-zinc-400 mt-1">
                    Para reagendar en otra fecha u horario, cancela primero la cita existente.
                </p>
            </div>
            <a href="{{ route('cliente.citas') }}" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-black uppercase tracking-wider font-heading whitespace-nowrap transition">
                Ver / Cancelar Cita
            </a>
        </div>
    @endif

    <form action="{{ route('cliente.agendar.store') }}" method="POST" class="space-y-6" id="form_agendar">
        @csrf
        <input type="hidden" name="barbero_id" id="input_barbero_id" required>
        <input type="hidden" name="hora_inicio" id="input_hora_inicio" required>

        <!-- 1. Selección de Barbero -->
        <div>
            <label class="block text-xs uppercase text-zinc-300 mb-2.5 font-bold font-heading flex items-center justify-between">
                <span>1. Selecciona a tu Barbero</span>
                <span id="label_barbero_elegido" class="text-red-500 font-semibold normal-case font-sans"></span>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($barberos as $b)
                <label class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-[#0B0B0B] border border-zinc-800 hover:border-red-600/70 cursor-pointer transition has-[:checked]:border-red-600 has-[:checked]:bg-red-950/20">
                    <input type="radio" name="barbero_radio" value="{{ $b->id }}" data-nombre="{{ $b->name }}" onchange="onBarberoChanged(this)" class="text-red-600 focus:ring-0">
                    @if($b->foto)
                        <img src="{{ asset($b->foto) }}" alt="{{ $b->name }}" class="h-12 w-12 rounded-xl object-cover border-2 border-red-600 shadow flex-shrink-0">
                    @else
                        <div class="h-12 w-12 rounded-xl bg-zinc-900 flex items-center justify-center font-black text-red-500 border border-zinc-700 flex-shrink-0 font-heading">
                            {{ strtoupper(substr($b->name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <strong class="block text-sm text-white font-heading">{{ $b->name }}</strong>
                        <span class="text-[11px] text-zinc-400 block">{{ $b->rol === 'superadmin' ? 'Master Barber' : 'Barbero Profesional' }}</span>
                    </div>
                </label>
                @endforeach
            </div>
        </div>

        <!-- 2. Selección de Servicio -->
        <div>
            <label class="block text-xs uppercase text-zinc-300 mb-2 font-bold font-heading">
                2. Selecciona el Servicio
            </label>
            <select name="servicio_id" id="select_servicio" required onchange="onServicioOrFechaChanged()" class="w-full px-3.5 py-3 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                <option value="">-- Elige un servicio del catálogo --</option>
                @foreach($servicios as $s)
                    <option value="{{ $s->id }}" data-duracion="{{ $s->duracion_minutos }}" data-precio="{{ $s->precio }}" data-imagen="{{ $s->imagen ? asset($s->imagen) : '' }}">
                        {{ $s->nombre }} &bull; ${{ number_format($s->precio, 2) }} (Duración: {{ $s->duracion_minutos }} min)
                    </option>
                @endforeach
            </select>
        </div>

        <!-- 3. Selección de Fecha -->
        <div>
            <label class="block text-xs uppercase text-zinc-300 mb-2 font-bold font-heading">
                3. Selecciona la Fecha
            </label>
            <input type="date" name="fecha" id="input_fecha" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" onchange="onServicioOrFechaChanged()"
                class="w-full px-3.5 py-3 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
        </div>

        <!-- 4. Turnos Disponibles Calculados -->
        <div>
            <div class="flex justify-between items-center mb-2">
                <label class="block text-xs uppercase text-zinc-300 font-bold font-heading">
                    4. Horarios Disponibles para este Servicio
                </label>
                <span id="indicador_carga" class="text-xs text-amber-400 hidden font-semibold animate-pulse">Consultando agenda en vivo...</span>
            </div>

            <div id="contenedor_turnos" class="p-4 sm:p-5 rounded-2xl bg-[#0B0B0B] border border-zinc-800 min-h-24">
                <p id="mensaje_turnos" class="text-xs text-zinc-400 text-center py-5">
                    Selecciona un barbero, un servicio y la fecha para consultar los turnos disponibles.
                </p>
                <div id="grid_turnos" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 hidden">
                    <!-- Turnos inyectados por JavaScript -->
                </div>
            </div>
        </div>

        <button type="submit" id="btn_confirmar" disabled class="w-full py-3.5 rounded-xl bg-zinc-800 text-zinc-300 font-black uppercase tracking-wider text-sm font-heading cursor-not-allowed transition">
            Confirmar Reservación
        </button>
    </form>
</div>

<script>
let barberoSeleccionado = null;
let turnoSeleccionado = null;

function onBarberoChanged(radio) {
    barberoSeleccionado = radio.value;
    document.getElementById('input_barbero_id').value = radio.value;
    document.getElementById('label_barbero_elegido').textContent = '• ' + radio.dataset.nombre;
    onServicioOrFechaChanged();
}

function onServicioOrFechaChanged() {
    const servicioId = document.getElementById('select_servicio').value;
    const fecha = document.getElementById('input_fecha').value;
    const gridTurnos = document.getElementById('grid_turnos');
    const mensajeTurnos = document.getElementById('mensaje_turnos');
    const indicador = document.getElementById('indicador_carga');
    const btnConfirmar = document.getElementById('btn_confirmar');
    const inputHora = document.getElementById('input_hora_inicio');

    turnoSeleccionado = null;
    inputHora.value = '';
    deshabilitarBoton();

    if (!barberoSeleccionado || !servicioId || !fecha) {
        gridTurnos.classList.add('hidden');
        mensajeTurnos.classList.remove('hidden');
        mensajeTurnos.textContent = 'Selecciona barbero, servicio y fecha para mostrar turnos disponibles.';
        return;
    }

    gridTurnos.classList.add('hidden');
    mensajeTurnos.classList.remove('hidden');
    mensajeTurnos.textContent = 'Consultando disponibilidad en tiempo real...';
    indicador.classList.remove('hidden');

    const url = `{{ route('cliente.agendar.turnos') }}?barbero_id=${barberoSeleccionado}&servicio_id=${servicioId}&fecha=${fecha}`;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            indicador.classList.add('hidden');
            if (!data.success || !data.turnos || data.turnos.length === 0) {
                gridTurnos.innerHTML = '';
                gridTurnos.classList.add('hidden');
                mensajeTurnos.classList.remove('hidden');
                mensajeTurnos.innerHTML = `⚠️ <strong>Sin disponibilidad:</strong> El barbero no atiende este día o todos los bloques para un servicio de ${data.duracion_minutos || ''} min ya están reservados.`;
                return;
            }

            mensajeTurnos.classList.add('hidden');
            gridTurnos.innerHTML = '';
            gridTurnos.classList.remove('hidden');

            data.turnos.forEach(turno => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'py-2.5 px-3 rounded-xl border border-zinc-700 bg-[#1F1F1F] hover:border-blue-500 text-xs text-white font-semibold transition text-center flex flex-col items-center justify-center';
                btn.innerHTML = `
                    <span class="text-sm font-bold text-blue-400 font-heading">${turno.inicio}</span>
                    <span class="text-[10px] text-zinc-400">hasta ${turno.fin}</span>
                `;
                btn.onclick = () => seleccionarTurno(btn, turno.inicio);
                gridTurnos.appendChild(btn);
            });
        })
        .catch(err => {
            indicador.classList.add('hidden');
            mensajeTurnos.textContent = 'Ocurrió un error al consultar turnos. Por favor intenta de nuevo.';
        });
}

function seleccionarTurno(boton, horaInicio) {
    document.querySelectorAll('#grid_turnos button').forEach(b => {
        b.classList.remove('border-blue-600', 'bg-blue-950/40', 'ring-2', 'ring-blue-600');
        b.classList.add('border-zinc-700', 'bg-[#1F1F1F]');
    });

    boton.classList.remove('border-zinc-700', 'bg-[#1F1F1F]');
    boton.classList.add('border-blue-600', 'bg-blue-950/40', 'ring-2', 'ring-blue-600');

    document.getElementById('input_hora_inicio').value = horaInicio;
    turnoSeleccionado = horaInicio;
    habilitarBoton();
}

function habilitarBoton() {
    const btn = document.getElementById('btn_confirmar');
    btn.disabled = false;
    btn.className = 'w-full py-3.5 rounded-xl btn-accent font-black uppercase tracking-wider text-sm font-heading shadow-xl shadow-blue-700/25 hover:brightness-110 transition cursor-pointer';
}

function deshabilitarBoton() {
    const btn = document.getElementById('btn_confirmar');
    btn.disabled = true;
    btn.className = 'w-full py-3.5 rounded-xl bg-zinc-800 text-zinc-300 font-black uppercase tracking-wider text-sm font-heading cursor-not-allowed transition';
}
</script>
@endsection