@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-black uppercase text-white">Agendar Nueva Cita</h1>
        <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded bg-zinc-800 text-xs uppercase font-bold">Volver</a>
    </div>

    <form action="{{ route('cliente.agendar.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs uppercase text-zinc-400 mb-2 font-bold">1. Selecciona tu Barbero</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-2">
                @foreach($barberos as $b)
                <label class="flex items-center gap-3 p-3 rounded-xl bg-zinc-950 border border-zinc-800 hover:border-red-600 cursor-pointer transition has-[:checked]:border-red-600 has-[:checked]:bg-red-950/20">
                    <input type="radio" name="barbero_radio" value="{{ $b->id }}" onchange="seleccionarBarberoRadio('{{ $b->id }}')" class="text-red-600 focus:ring-0">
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
            <select name="barbero_id" id="select_barbero" required onchange="filtrarHorarios()" class="hidden">
                <option value="">-- Elige un barbero --</option>
                @foreach($barberos as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs uppercase text-zinc-400 mb-1">2. Selecciona el Servicio</label>
            <select name="servicio_id" required class="w-full px-3 py-2.5 rounded-lg bg-zinc-950 border border-zinc-700">
                @foreach($servicios as $s)
                    <option value="{{ $s->id }}">{{ $s->nombre }} - ${{ $s->precio }} ({{ $s->duracion_minutos }} min)</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs uppercase text-zinc-400 mb-1">3. Horario Disponible</label>
            <select name="horario_id" id="select_horario" required class="w-full px-3 py-2.5 rounded-lg bg-zinc-950 border border-zinc-700">
                <option value="">-- Primero elige un barbero --</option>
                @foreach($horarios as $h)
                    <option value="{{ $h->id }}" data-barbero="{{ $h->barbero_id }}">
                        {{ $h->fecha }} | {{ substr($h->hora_inicio, 0, 5) }} - {{ substr($h->hora_fin, 0, 5) }} ({{ $h->barbero->name }})
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="w-full py-3 rounded-lg btn-accent font-black uppercase tracking-wider">
            Confirmar Reservación
        </button>
    </form>
</div>

<script>
function seleccionarBarberoRadio(id) {
    document.getElementById('select_barbero').value = id;
    filtrarHorarios();
}

function filtrarHorarios() {
    const barberoId = document.getElementById('select_barbero').value;
    const options = document.querySelectorAll('#select_horario option[data-barbero]');
    options.forEach(opt => {
        opt.style.display = (!barberoId || opt.dataset.barbero === barberoId) ? 'block' : 'none';
    });
    document.getElementById('select_horario').value = '';
}
</script>
@endsection
