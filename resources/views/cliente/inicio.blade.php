@extends('layouts.app')

@section('content')
<div class="space-y-10">

    <!-- HERO BANNER BARBERGO GDL -->
    <div class="relative overflow-hidden rounded-3xl border border-zinc-800 bg-[#1F1F1F] shadow-2xl">
        <div class="absolute inset-0 z-0">
            <img src="{{ asset('images/barbergo/banners/hero-inicio.jpg') }}" alt="BarberGo GDL Hero" class="w-full h-full object-cover object-center opacity-30">
            <div class="absolute inset-0 bg-gradient-to-t md:bg-gradient-to-r from-[#0B0B0B] via-[#0B0B0B]/80 to-transparent"></div>
        </div>

        <div class="relative z-10 p-6 sm:p-10 md:p-14 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-red-600/20 border border-red-500/40 text-red-400 text-xs font-bold uppercase tracking-widest font-heading mb-4">
                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                Guadalajara &bull; ZMG
            </div>

            <h1 class="text-3xl sm:text-4xl md:text-5xl font-black uppercase text-white font-heading tracking-tight leading-none mb-3">
                Agenda tu cita, <span class="text-red-500">elige tu estilo</span>
            </h1>

            <p class="text-sm sm:text-base text-zinc-300 font-sans mb-6 leading-relaxed">
                Bienvenido a <strong class="text-white font-semibold">{{ $barberia->nombre }}</strong>. Reserva tu lugar con nuestros barberos profesionales en Guadalajara. Calidad de primer nivel, puntualidad y la mejor vibra urbana.
            </p>

            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('cliente.agendar') }}" class="px-7 py-3.5 rounded-xl btn-accent font-black uppercase tracking-wider text-sm font-heading shadow-xl shadow-blue-700/25 flex items-center gap-2">
                    <span>💈</span> Agendar Mi Cita Ahora
                </a>
                <a href="#servicios-section" class="px-5 py-3.5 rounded-xl bg-zinc-800/80 hover:bg-zinc-700 text-white font-bold uppercase tracking-wider text-xs font-heading border border-zinc-700 transition">
                    Ver Servicios
                </a>
            </div>

            <div class="mt-8 pt-6 border-t border-zinc-800/80 flex flex-wrap items-center gap-6 text-xs text-zinc-400">
                <div class="flex items-center gap-2">
                    <span class="text-red-500 font-bold">📍</span>
                    <span>{{ $barberia->direccion }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-red-500 font-bold">⏰</span>
                    <span>{{ $barberia->horarios }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN DE SERVICIOS -->
    <div id="servicios-section" class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <span class="text-xs uppercase font-bold tracking-widest text-red-500 font-heading">Catálogo de Servicios</span>
                <h2 class="text-2xl sm:text-3xl font-black uppercase text-white font-heading mt-1">Nuestros Servicios</h2>
                <p class="text-xs text-zinc-400 mt-1">Cortes modernos, afeitado tradicional y cuidado personal con los mejores productos.</p>
            </div>
            <a href="{{ route('cliente.agendar') }}" class="text-xs text-red-400 hover:text-red-300 font-bold uppercase tracking-wider flex items-center gap-1 font-heading">
                Ver disponibilidad completa &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($servicios as $s)
            <div class="group bg-[#1F1F1F] border border-zinc-800 hover:border-red-600/60 rounded-2xl overflow-hidden transition-all duration-300 shadow-lg flex flex-col justify-between">
                <div>
                    <div class="relative h-48 w-full overflow-hidden bg-zinc-950">
                        @if($s->imagen && (str_starts_with($s->imagen, 'http') || file_exists(public_path($s->imagen))))
                            <img src="{{ str_starts_with($s->imagen, 'http') ? $s->imagen : asset($s->imagen) }}" alt="{{ $s->nombre }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        @else
                            <img src="{{ asset('images/barbergo/servicios/corte-cabello.jpg') }}" alt="{{ $s->nombre }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-[#1F1F1F] via-transparent to-transparent"></div>
                        <div class="absolute top-3 right-3 px-3 py-1 rounded-full bg-black/75 backdrop-blur border border-zinc-700 text-xs font-bold text-white font-heading">
                            ⏱ {{ $s->duracion_minutos }} min
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="flex justify-between items-start gap-2 mb-2">
                            <h3 class="text-lg font-black uppercase text-white font-heading group-hover:text-red-500 transition">
                                {{ $s->nombre }}
                            </h3>
                            <span class="text-lg font-black text-red-500 font-heading whitespace-nowrap">
                                ${{ number_format($s->precio, 2) }}
                            </span>
                        </div>
                        <p class="text-xs text-zinc-400 line-clamp-2 leading-relaxed">
                            {{ $s->descripcion ?? 'Servicio profesional realizado por expertos barberos con atención personalizada.' }}
                        </p>
                    </div>
                </div>

                <div class="p-5 pt-0">
                    <a href="{{ route('cliente.agendar') }}" class="w-full block text-center py-2.5 rounded-xl bg-zinc-800 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider font-heading transition">
                        Agendar Servicio
                    </a>
                </div>
            </div>
            @empty
            <div class="col-span-full p-8 text-center bg-[#1F1F1F] border border-zinc-800 rounded-2xl text-zinc-400 text-sm">
                No hay servicios registrados en este momento.
            </div>
            @endforelse
        </div>
    </div>

    <!-- SECCIÓN DE BARBEROS -->
    <div class="space-y-5">
        <div>
            <span class="text-xs uppercase font-bold tracking-widest text-red-500 font-heading">Equipo Profesional</span>
            <h2 class="text-2xl sm:text-3xl font-black uppercase text-white font-heading mt-1">Nuestros Barberos</h2>
            <p class="text-xs text-zinc-400 mt-1">Conoce al equipo de especialistas dedicados a tu imagen personal en Guadalajara.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($barberos as $barbero)
            <div class="bg-[#1F1F1F] border border-zinc-800 hover:border-zinc-700 rounded-2xl p-5 flex flex-col justify-between shadow-lg transition">
                <div>
                    <div class="flex items-center gap-3.5 mb-4">
                        @if($barbero->foto)
                            <img src="{{ asset($barbero->foto) }}" alt="{{ $barbero->name }}" class="h-16 w-16 rounded-2xl object-cover border-2 border-red-600 shadow-md flex-shrink-0">
                        @else
                            <div class="h-16 w-16 rounded-2xl bg-zinc-900 border border-zinc-700 flex items-center justify-center font-black text-2xl text-red-500 shadow-inner flex-shrink-0 font-heading">
                                {{ strtoupper(substr($barbero->name, 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <h3 class="font-black text-white text-base font-heading">{{ $barbero->name }}</h3>
                            <div class="flex items-center gap-2 mt-0.5">
                                @if($barbero->promedioCalificacion())
                                    <span class="text-xs text-amber-400 font-bold">★ {{ $barbero->promedioCalificacion() }}</span>
                                    <span class="text-[10px] text-zinc-400">({{ $barbero->totalResenas() }} reseñas)</span>
                                @else
                                    <span class="text-[11px] text-zinc-500 italic">Nuevo Barbero</span>
                                @endif
                            </div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded bg-zinc-900 border border-zinc-800 text-[10px] uppercase font-bold text-red-400 font-heading">
                                {{ $barbero->rol === 'superadmin' ? 'Master Barber' : 'Barbero Profesional' }}
                            </span>
                        </div>
                    </div>

                    <p class="text-xs text-zinc-400 mb-4 leading-relaxed">
                        {{ $barbero->descripcion ?? 'Especialista en cortes modernos, degradados perfectos, perfilado de barba y estilo urbano.' }}
                    </p>

                    @if($barbero->galeria->count() > 0)
                    <div class="grid grid-cols-3 gap-2 mb-4">
                        @foreach($barbero->galeria->take(3) as $g)
                            @if($g->tipo === 'imagen')
                                <img src="{{ asset($g->archivo) }}" onclick="abrirPortafolioBarbero({{ $barbero->id }})" class="h-16 w-full object-cover rounded-lg border border-zinc-800 hover:border-red-600 cursor-pointer transition" alt="Corte de {{ $barbero->name }}">
                            @else
                                <video src="{{ asset($g->archivo) }}" onclick="abrirPortafolioBarbero({{ $barbero->id }})" class="h-16 w-full object-cover rounded-lg border border-zinc-800 hover:border-red-600 cursor-pointer transition" muted></video>
                            @endif
                        @endforeach
                    </div>
                    @endif
                </div>

                <button type="button" onclick="abrirPortafolioBarbero({{ $barbero->id }})" class="w-full text-center py-2.5 rounded-xl bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 hover:border-red-600/50 text-xs font-black uppercase text-zinc-200 hover:text-white transition font-heading">
                    Ver Portafolio de {{ explode(' ', $barbero->name)[0] }}
                    @if($barbero->galeria->count() > 0)
                        <span class="ml-1 text-red-400">({{ $barbero->galeria->count() }})</span>
                    @endif
                </button>
            </div>
            @endforeach
        </div>
    </div>

    <!-- BANNER COBERTURA ZMG & COMPROMISO -->
    <div class="relative overflow-hidden rounded-3xl border border-zinc-800 bg-[#1F1F1F] p-8 md:p-12 shadow-2xl">
        <div class="absolute inset-0 z-0">
            <img src="{{ asset('images/barbergo/banners/cobertura-zmg.jpg') }}" alt="Cobertura ZMG" class="w-full h-full object-cover opacity-25">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0B0B0B] via-[#0B0B0B]/85 to-transparent"></div>
        </div>

        <div class="relative z-10 max-w-xl">
            <span class="text-xs uppercase font-bold tracking-widest text-red-500 font-heading block mb-2">Zona Metropolitana de Guadalajara</span>
            <h2 class="text-2xl sm:text-3xl font-black uppercase text-white font-heading leading-tight mb-3">
                Tu Experiencia de Barbería en Guadalajara
            </h2>
            <p class="text-xs sm:text-sm text-zinc-300 leading-relaxed mb-6">
                Sin filas ni tiempos muertos. Agenda con anticipación en nuestra barbería física, elige tu horario ideal y recibe confirmación directa en tu WhatsApp.
            </p>
            <div class="flex items-center gap-4">
                <a href="{{ route('cliente.agendar') }}" class="px-6 py-3 rounded-xl btn-accent font-black uppercase tracking-wider text-xs font-heading shadow-lg">
                    Reservar Cita
                </a>
                <a href="{{ route('cliente.contacto') }}" class="px-5 py-3 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-white text-xs font-bold uppercase tracking-wider font-heading">
                    Ver Ubicación
                </a>
            </div>
        </div>
    </div>

</div>

<!-- MODAL PORTAFOLIO DE CORTES Y VIDEOS DEL BARBERO -->
<div id="modalPortafolioBarbero" onclick="if(event.target === this) cerrarPortafolioBarbero()" class="fixed inset-0 bg-black/85 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-[#1F1F1F] border border-zinc-800 rounded-3xl max-w-4xl w-full max-h-[88vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-800">
            <div>
                <span class="text-[10px] uppercase font-bold tracking-widest text-red-500 font-heading block">Portafolio de Cortes y Videos</span>
                <h3 id="portafolio_barbero_nombre" class="text-lg sm:text-xl font-black uppercase text-white font-heading"></h3>
            </div>
            <button type="button" onclick="cerrarPortafolioBarbero()" class="h-9 w-9 rounded-full bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 text-zinc-300 hover:text-white font-bold flex items-center justify-center transition">✕</button>
        </div>

        <div id="portafolio_contenido" class="p-6 overflow-y-auto flex-grow"></div>

        <div class="px-6 py-3.5 border-t border-zinc-800 bg-[#141414] flex justify-between items-center gap-3">
            <span id="portafolio_contador" class="text-xs text-zinc-400"></span>
            <div class="flex items-center gap-2">
                <a href="{{ route('cliente.agendar') }}" class="px-4 py-2 rounded-xl btn-accent text-xs font-black uppercase font-heading">Agendar Cita</a>
                <button type="button" onclick="cerrarPortafolioBarbero()" class="px-4 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-xs font-bold uppercase text-zinc-200 transition">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@php
    $portafoliosData = $barberos->mapWithKeys(function ($b) {
        return [$b->id => [
            'nombre' => $b->name,
            'items' => $b->galeria->map(function ($g) {
                return [
                    'tipo' => $g->tipo,
                    'url' => asset($g->archivo),
                ];
            })->values(),
        ]];
    });
@endphp

<script>
    const portafoliosBarberos = @json($portafoliosData);

    function abrirPortafolioBarbero(barberoId) {
        const data = portafoliosBarberos[barberoId];
        if (!data) return;

        document.getElementById('portafolio_barbero_nombre').textContent = data.nombre;
        const contenedor = document.getElementById('portafolio_contenido');
        const contador = document.getElementById('portafolio_contador');

        if (!data.items || data.items.length === 0) {
            contador.textContent = '0 archivos publicados';
            contenedor.innerHTML = `
                <div class="text-center py-12 space-y-2">
                    <p class="text-zinc-300 font-bold text-sm">Este barbero aún no ha subido fotos o videos de sus cortes.</p>
                    <p class="text-zinc-500 text-xs">Pronto verás aquí sus trabajos más recientes.</p>
                </div>
            `;
        } else {
            contador.textContent = `${data.items.length} ${data.items.length === 1 ? 'trabajo publicado' : 'trabajos publicados'}`;
            const cards = data.items.map(item => {
                if (item.tipo === 'imagen') {
                    return `
                        <a href="${item.url}" target="_blank" class="group block rounded-2xl overflow-hidden border border-zinc-800 hover:border-red-600/70 bg-black transition">
                            <img src="${item.url}" alt="Corte de ${data.nombre}" class="w-full h-64 object-cover group-hover:scale-105 transition duration-300">
                        </a>
                    `;
                }
                return `
                    <div class="rounded-2xl overflow-hidden border border-zinc-800 bg-black">
                        <video src="${item.url}" controls playsinline class="w-full h-64 object-cover"></video>
                    </div>
                `;
            }).join('');

            contenedor.innerHTML = `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">${cards}</div>`;
        }

        document.getElementById('modalPortafolioBarbero').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function cerrarPortafolioBarbero() {
        const modal = document.getElementById('modalPortafolioBarbero');
        modal.querySelectorAll('video').forEach(v => v.pause());
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrarPortafolioBarbero();
    });
</script>
@endsection