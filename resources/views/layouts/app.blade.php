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
            color-scheme: dark;
            --bg: #0B0B0B;
            --surface: #1F1F1F;
            --primary: #E10600;
            --primary-hover: #B90500;
            --barber-blue: #1D4ED8;
            --barber-blue-hover: #1E40AF;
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
            background-color: var(--barber-blue);
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            transition: all 0.2s ease;
        }
        .btn-accent:hover, .btn-primary:hover {
            background-color: var(--barber-blue-hover);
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
        /* Con color-scheme: dark el navegador ya dibuja el ícono en blanco; NO aplicar invert(1) porque lo vuelve negro */
        input[type="date"],
        input[type="time"],
        input[type="datetime-local"] {
            color-scheme: dark;
            color: #ffffff !important;
        }
        input[type="date"]::-webkit-calendar-picker-indicator,
        input[type="time"]::-webkit-calendar-picker-indicator,
        input[type="datetime-local"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
            opacity: 0.95;
            filter: brightness(1.3);
            transition: opacity 0.2s, filter 0.2s;
        }
        input[type="date"]::-webkit-calendar-picker-indicator:hover,
        input[type="time"]::-webkit-calendar-picker-indicator:hover,
        input[type="datetime-local"]::-webkit-calendar-picker-indicator:hover {
            opacity: 1;
            filter: brightness(1.6) drop-shadow(0 0 3px rgba(59, 130, 246, 0.85));
        }

        /* Contraste garantizado en campos de formulario oscuros y autocompletado */
        input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]),
        select,
        textarea {
            color: #ffffff;
        }
        input::placeholder,
        textarea::placeholder {
            color: #a1a1aa;
            opacity: 1;
        }
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        textarea:-webkit-autofill,
        select:-webkit-autofill {
            -webkit-text-fill-color: #ffffff !important;
            -webkit-box-shadow: 0 0 0px 1000px #18181b inset !important;
            transition: background-color 5000s ease-in-out 0s;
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
                @if($tenant && $tenant->logo && (str_starts_with($tenant->logo, 'http') || file_exists(public_path($tenant->logo))))
                    <img src="{{ str_starts_with($tenant->logo, 'http') ? $tenant->logo : asset($tenant->logo) }}" alt="BarberGo GDL" class="h-11 w-11 rounded-xl object-contain border border-red-600/60 p-0.5 bg-zinc-950 shadow-md transition group-hover:scale-105">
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
</body>
</html>
