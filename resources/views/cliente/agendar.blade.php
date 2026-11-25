@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto bg-zinc-900 border border-zinc-800 rounded-2xl p-6 shadow-2xl">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-black uppercase text-white">Agendar Nueva Cita</h1>
            <p class="text-xs text-zinc-400">Los turnos se calculan en vivo según la duración del servicio que elijas.</p>
        </div>
        <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-zinc-700 text-xs uppercase font-bold text-zinc-300">Volver</a>
    </div>

    @if($errors->any())
        <div class="p-3 mb-4 rounded-lg bg-red-950/60 border border-red-800 text-red-300 text-xs">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(isset($citaActiva) && $citaActiva)
        <div class="p-4 mb-6 rounded-xl bg-amber-950/40 border border-amber-600/50 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <strong class="text-amber-400 text-sm block font-bold flex items-center gap-1.5">
                    <span>⚠️</span> Ya cuentas con una cita confirmada
                </strong>
                <p class="text-xs text-zinc-300 mt-0.5">
                    Tienes reservado: <strong class="text-white">{{ $citaActiva->servicio->nombre }}</strong> con {{ $citaActiva->barbero->name }} el <strong class="text-white">{{ $citaActiva->fecha }}</strong> a las <strong class="text-white">{{ substr($citaActiva->hora_inicio, 0, 5) }} hrs</strong>.
                </p>
                <p class="text-[11px] text-zinc-400 mt-1">
                    Cada cuenta es privada y personal: solo puedes tener 1 cita activa a la vez. Si deseas cambiar de horario o servicio, cancela la actual.
                </p>
            </div>
            <a href="{{ route('cliente.citas') }}" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-xs font-black uppercase tracking-wider whitespace-nowrap transition">
                Ver / Cancelar Cita
            </a>
        </div>
    @endif

    <form action="{{ route('cliente.agendar.store') }}" method="POST" class="space-y-5" id="form_agendar">
        @csrf
        <input type="hidden" name="barbero_id" id="input_barbero_id" required>
        <input type="hidden" name="hora_inicio" id="input_hora_inicio" required>

        <!-- 1. Selección de Barbero -->
        <div>
            <label class="block text-xs uppercase text-zinc-400 mb-2 font-bold flex items-center justify-between">
                <span>1. Selecciona tu Barbero</span>
                <span id="label_barbero_elegido" class="text-red-500 font-semibold normal-case"></span>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($barberos as $b)
                <label class="flex items-center gap-3 p-3 rounded-xl bg-zinc-950 border border-zinc-800 hover:border-red-600 cursor-pointer transition has-[:checked]:border-red-600 has-[:checked]:bg-red-950/20">
                    <input type="radio" name="barbero_radio" value="{{ $b->id }}" data-nombre="{{ $b->name }}" onchange="onBarberoChanged(this)" class="text-red-600 focus:ring-0">
                    @if($b->foto)
                        <img src="{{ asset($b->foto) }}" alt="{{ $b->name }}" class="h-12 w-12 rounded-full object-cover border-2 border-red-600 shadow flex-shrink-0">
                    @else
                        <div class="h-12 w-12 rounded-full bg-zinc-800 flex items-center justify-center font-bold text-red-500 border border-zinc-700 flex-shrink-0">
                            {{ strtoupper(substr($b->name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <strong class="block text-sm text-white">{{ $b->name }}</strong>
                        <span class="text-[11px] text-zinc-400 block">{{ $b->rol === 'superadmin' ? 'Master Barber / Dueño' : 'Barbero Profesional' }}</span>
                    </div>
                </label>
                @endforeach
            </div>
        </div>

        <!-- 2. Selección de Servicio -->
        <div>
            <label class="block text-xs uppercase text-zinc-400 mb-1 font-bold">2. Selecciona el Servicio (con duración real)</label>
            <select name="servicio_id" id="select_servicio" required onchange="onServicioOrFechaChanged()" class="w-full px-3 py-2.5 rounded-lg bg-zinc-950 border border-zinc-700 text-xs text-white">
                <option value="">-- Selecciona un servicio --</option>
                @foreach($servicios as $s)
                    <option value="{{ $s->id }}" data-duracion="{{ $s->duracion_minutos }}" data-precio="{{ $s->precio }}">
                        {{ $s->nombre }} - ${{ number_format($s->precio, 2) }} (Duración: {{ $s->duracion_minutos }} min)
                    </option>
                @endforeach
            </select>
        </div>

        <!-- 3. Selección de Fecha -->
        <div>
            <label class="block text-xs uppercase text-zinc-400 mb-1 font-bold">3. Selecciona la Fecha</label>
            <input type="date" name="fecha" id="input_fecha" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" onchange="onServicioOrFechaChanged()"
                class="w-full px-3 py-2.5 rounded-lg bg-zinc-950 border border-zinc-700 text-xs text-white">
        </div>

        <!-- 4. Turnos Disponibles Calculados -->
        <div>
            <div class="flex justify-between items-center mb-2">
                <label class="block text-xs uppercase text-zinc-400 font-bold">4. Horarios Disponibles para este Servicio</label>
                <span id="indicador_carga" class="text-xs text-yellow-500 hidden font-semibold">Calculando turnos...</span>
            </div>

            <div id="contenedor_turnos" class="p-4 rounded-xl bg-zinc-950 border border-zinc-800 min-h-24">
                <p id="mensaje_turnos" class="text-xs text-zinc-500 text-center py-4">
                    Selecciona un barbero, un servicio y la fecha para consultar los turnos disponibles.
                </p>
                <div id="grid_turnos" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 hidden">
                    <!-- Turnos inyectados por JavaScript -->
                </div>
            </div>
        </div>

        <button type="submit" id="btn_confirmar" disabled class="w-full py-3 rounded-lg bg-zinc-800 text-zinc-500 font-black uppercase tracking-wider cursor-not-allowed transition">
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
                mensajeTurnos.innerHTML = `⚠️ <strong>Sin disponibilidad:</strong> El barbero no trabaja este día, descansa en esta fecha o todos los bloques para un servicio de ${data.duracion_minutos || ''} min ya están ocupados.`;
                return;
            }

            mensajeTurnos.classList.add('hidden');
            gridTurnos.innerHTML = '';
            gridTurnos.classList.remove('hidden');

            data.turnos.forEach(turno => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'py-2 px-2.5 rounded-lg border border-zinc-700 bg-zinc-900 hover:border-red-500 text-xs text-white font-semibold transition text-center flex flex-col items-center justify-center';
                btn.innerHTML = `
                    <span class="text-sm font-bold text-red-500">${turno.inicio}</span>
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
        b.classList.remove('border-red-600', 'bg-red-950/40', 'ring-2', 'ring-red-600');
        b.classList.add('border-zinc-700', 'bg-zinc-900');
    });

    boton.classList.remove('border-zinc-700', 'bg-zinc-900');
    boton.classList.add('border-red-600', 'bg-red-950/40', 'ring-2', 'ring-red-600');

    document.getElementById('input_hora_inicio').value = horaInicio;
    turnoSeleccionado = horaInicio;
    habilitarBoton();
}

function habilitarBoton() {
    const btn = document.getElementById('btn_confirmar');
    btn.disabled = false;
    btn.className = 'w-full py-3 rounded-lg btn-accent font-black uppercase tracking-wider shadow-lg hover:brightness-110 transition cursor-pointer';
}

function deshabilitarBoton() {
    const btn = document.getElementById('btn_confirmar');
    btn.disabled = true;
    btn.className = 'w-full py-3 rounded-lg bg-zinc-800 text-zinc-500 font-black uppercase tracking-wider cursor-not-allowed transition';
}
</script>
@endsection
