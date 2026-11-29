<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'BarberGo GDL — Agenda tu cita, elige tu estilo' }} | BarberGO_GDL_Citas</title>
    
    <!-- Favicon e Icono de App oficial BarberGo GDL -->
    <link rel="icon" type="image/png" href="{{ asset('images/barbergo/marca/icono-app.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/barbergo/marca/icono-app.png') }}">

    <!-- Google Fonts: Montserrat & Poppins (BarberGo GDL Kit) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,300..900;1,300..900&family=Poppins:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    @php
        $tenant = Auth::check() && Auth::user()->barberia_id ? Auth::user()->barberia : null;
        $primaryColor = '#E10600';
        $primaryHover = '#B90500';
        $surfaceColor = '#1F1F1F';
        $bgColor = '#0B0B0B';
        $accentBlue = '#0057FF';
    @endphp
    <style>
        /* BarberGo GDL — Agenda de Citas Oficial */
        :root {
            --bg: #0B0B0B;
            --surface: #1F1F1F;
            --primary: #E10600;
            --primary-hover: #B90500;
            --text: #FFFFFF;
            --muted: #9E9E9E;
            --accent: #0057FF;
            --tenant-bg: #0B0B0B;
            --tenant-accent: #E10600;
        }
        body {
            background-color: #0B0B0B;
            color: #FFFFFF;
            font-family: 'Poppins', sans-serif;
        }
        h1, h2, h3, h4, h5, h6, .font-heading, .brand-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
        }
        .bg-surface {
            background-color: var(--surface);
        }
        .btn-accent, .btn-primary {
            background-color: var(--primary);
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            transition: all 0.2s ease;
        }
        .btn-accent:hover, .btn-primary:hover {
            background-color: var(--primary-hover);
            filter: brightness(1.1);
            transform: translateY(-1px);
        }
        .text-accent {
            color: var(--primary);
        }
        .border-accent {
            border-color: var(--primary);
        }
        .badge-barbergo-blue {
            background-color: rgba(0, 87, 255, 0.15);
            border: 1px solid rgba(0, 87, 255, 0.4);
            color: #60a5fa;
        }

        /* Corrección de contraste para selectores de Fecha y Hora en navegadores basados en Webkit/Chromium */
        input[type="date"],
        input[type="time"] {
            color-scheme: dark;
            color: #ffffff !important;
        }
        input[type="date"]::-webkit-calendar-picker-indicator,
        input[type="time"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
            filter: invert(1) brightness(1.2);
            opacity: 0.85;
            transition: opacity 0.2s, filter 0.2s;
        }
        input[type="date"]::-webkit-calendar-picker-indicator:hover,
        input[type="time"]::-webkit-calendar-picker-indicator:hover {
            opacity: 1;
            filter: invert(1) brightness(1.5) drop-shadow(0 0 2px rgba(225, 6, 0, 0.8));
        }

        /* Ajuste de selectores y campos de formulario oscuros */
        select option {
            background-color: #1F1F1F;
            color: #ffffff;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between font-sans antialiased">
    <!-- HEADER -->
    <header class="border-b border-zinc-800 bg-[#0B0B0B]/95 backdrop-blur sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ Auth::check() && Auth::user()->rol === 'cliente' ? route('cliente.inicio') : url('/') }}" class="flex items-center gap-3 group text-decoration-none">
                @if($tenant && $tenant->logo && file_exists(public_path($tenant->logo)))
                    <img src="{{ asset($tenant->logo) }}" alt="BarberGo GDL" class="h-11 w-11 rounded-xl object-contain border border-red-600/60 p-0.5 bg-zinc-950 shadow-md transition group-hover:scale-105">
                @else
                    <img src="{{ asset('images/barbergo/marca/icono-app.png') }}" alt="BarberGo GDL" class="h-11 w-11 rounded-xl object-cover border border-red-600/60 p-0.5 bg-zinc-950 shadow-md transition group-hover:scale-105">
                @endif
                <div>
                    <span class="font-black tracking-wider text-lg uppercase text-white block leading-tight font-heading group-hover:text-red-500 transition">
                        {{ $tenant->nombre ?? 'BARBERGO GDL' }}
                    </span>
                    <span class="block text-[10px] text-zinc-400 tracking-wider uppercase font-semibold">
                        Agenda tu cita, elige tu estilo • GDL
                    </span>
                </div>
            </a>

            @auth
            <nav class="flex flex-wrap items-center gap-2 text-sm">
                @if(Auth::user()->rol === 'dueno_software')
                    <a href="{{ route('dueno.dashboard') }}" class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-zinc-700">Barberías</a>
                @elseif(Auth::user()->rol === 'superadmin')
                    <a href="{{ route('superadmin.dashboard') }}" class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-zinc-700">Administración</a>
                    <a href="{{ route('barbero.citas') }}" class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-zinc-700">Mis Citas (Barbero)</a>
                @elseif(Auth::user()->rol === 'admin')
                    <a href="{{ route('barbero.citas') }}" class="px-3 py-1.5 rounded bg-zinc-800 hover:bg-zinc-700">Mi Agenda & Portafolio</a>
                @elseif(Auth::user()->rol === 'cliente' && Auth::user()->barberia_id)
                    <a href="{{ route('cliente.inicio') }}" class="px-3 py-1.5 rounded hover:bg-zinc-800">Inicio</a>
                    <a href="{{ route('cliente.agendar') }}" class="px-3 py-1.5 rounded btn-accent font-semibold">Agendar Cita</a>
                    <a href="{{ route('cliente.citas') }}" class="px-3 py-1.5 rounded hover:bg-zinc-800">Mis Citas</a>
                    <a href="{{ route('cliente.productos') }}" class="px-3 py-1.5 rounded hover:bg-zinc-800">Productos</a>
                    <a href="{{ route('cliente.contacto') }}" class="px-3 py-1.5 rounded hover:bg-zinc-800">Contacto</a>
                    <a href="{{ route('cliente.perfil') }}" class="px-3 py-1.5 rounded hover:bg-zinc-800">Mi Perfil</a>
                @endif

                <!-- Identidad de Usuario y Avatar Personal -->
                <div class="flex items-center gap-2 px-2.5 py-1 rounded-lg bg-zinc-900 border border-zinc-800 ml-1">
                    @if(Auth::user()->foto)
                        <img src="{{ asset(Auth::user()->foto) }}" alt="{{ Auth::user()->name }}" class="h-7 w-7 rounded-full object-cover border border-red-600">
                    @else
                        <div class="h-7 w-7 rounded-full bg-zinc-800 border border-zinc-700 flex items-center justify-center text-xs font-bold text-red-500">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="hidden sm:block text-left text-xs leading-none">
                        <span class="font-bold text-white block text-[11px]">{{ explode(' ', Auth::user()->name)[0] }}</span>
                        <span class="text-[9px] text-zinc-400 font-semibold uppercase tracking-wider">
                            {{ Auth::user()->rol === 'superadmin' ? 'Superadmin' : (Auth::user()->rol === 'admin' ? 'Barbero' : (Auth::user()->rol === 'cliente' ? 'Cliente' : 'Dueño')) }}
                        </span>
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded border border-red-700 text-red-400 hover:bg-red-950 transition text-xs font-bold">
                        Salir
                    </button>
                </form>
            </nav>
            @endauth
        </div>
    </header>

    <!-- CONTENIDO -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 py-6">
        @if(session('success'))
            <div class="mb-4 p-4 rounded-lg bg-emerald-950/80 border border-emerald-600 text-emerald-200 flex justify-between items-center">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-400 font-bold">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-4 rounded-lg bg-red-950/80 border border-red-600 text-red-200">
                <ul class="list-disc list-inside text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- FOOTER OBLIGATORIO -->
    <footer class="border-t border-zinc-800 bg-[#0B0B0B] py-5 px-4 text-center text-xs text-zinc-400 font-sans">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-3">
            <div class="flex items-center gap-2">
                <img src="{{ asset('images/barbergo/marca/icono-app.png') }}" alt="BarberGo GDL" class="h-6 w-6 rounded object-contain">
                <p class="font-bold text-zinc-200 tracking-wider uppercase font-heading">
                    BarberGO GDL &bull; <span class="text-red-500 normal-case font-medium">Agenda tu cita, elige tu estilo</span>
                </p>
            </div>
            <div class="flex gap-4 text-xs text-zinc-400">
                <a href="{{ route('legal.terminos') }}" class="hover:text-white underline">Términos de Uso</a>
                <a href="{{ route('legal.privacidad') }}" class="hover:text-white underline">Aviso de Privacidad</a>
            </div>
        </div>
    </footer>
        {{-- WIDGET FLOTANTE DE WHATSAPP (Solo visible para Clientes) --}}
    @if($tenant && (!Auth::check() || Auth::user()->rol === 'cliente'))
        @php
            $telefonoWhatsApp = preg_replace('/[^0-9]/', '', $tenant->telefono ?? '5213310208143');
            $mensajeInicial = urlencode("Hola, quiero agendar una cita 💈");
            $enlaceWhatsApp = "https://wa.me/{$telefonoWhatsApp}?text={$mensajeInicial}";
        @endphp

        <div id="whatsapp-widget" style="position: fixed; bottom: 25px; right: 25px; z-index: 9999; display: flex; align-items: center; gap: 10px;">
            <!-- Globo de texto flotante -->
            <a href="{{ $enlaceWhatsApp }}" target="_blank" class="hidden sm:flex" style="text-decoration: none;">
                <div style="background: #18181b; color: #ffffff; padding: 10px 16px; border-radius: 20px; font-size: 14px; font-weight: 500; box-shadow: 0 4px 15px rgba(0,0,0,0.4); border: 1px solid #27272a; display: flex; align-items: center; gap: 8px;">
                    <span style="display: inline-block; width: 8px; height: 8px; background: #22c55e; border-radius: 50%; animation: pulse-green 1.5s infinite;"></span>
                    ¿Agendar por WhatsApp?
                </div>
            </a>

            <!-- Botón Circular de WhatsApp -->
            <a href="{{ $enlaceWhatsApp }}" target="_blank" title="Escríbenos por WhatsApp" style="background: #25D366; width: 56px; height: 56px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4); text-decoration: none; transition: transform 0.2s ease;">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="#ffffff" viewBox="0 0 24 24">
                    <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                </svg>
            </a>
        </div>

        <style>
            @keyframes pulse-green {
                0% { transform: scale(0.95); opacity: 0.8; }
                50% { transform: scale(1.3); opacity: 1; }
                100% { transform: scale(0.95); opacity: 0.8; }
            }
        </style>
    @endif
</body>
</html>
