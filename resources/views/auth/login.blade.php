<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso | BarberGO GDL - Agenda tu cita, elige tu estilo</title>
    <link rel="icon" type="image/png" href="{{ asset('images/barbergo/marca/icono-app.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,600;0,800;0,900;1,800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --bg: #0B0B0B;
            --surface: #1F1F1F;
            --primary: #E10600;
            --primary-hover: #B90500;
            --accent: #0057FF;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg);
            color: #ffffff;
        }
        .font-heading {
            font-family: 'Montserrat', sans-serif;
        }
        .btn-primary {
            background-color: var(--primary);
            color: #ffffff;
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            background-color: var(--primary-hover);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between bg-[#0B0B0B] text-zinc-100">
    <header class="p-4 border-b border-zinc-800 bg-[#0B0B0B]/90 backdrop-blur text-center">
        <div class="flex items-center justify-center gap-2">
            <img src="{{ asset('images/barbergo/marca/icono-app.png') }}" alt="BarberGo GDL" class="h-6 w-6 rounded object-contain">
            <span class="text-xs uppercase tracking-widest text-zinc-400 font-heading font-bold">
                BarberGO GDL &bull; Agenda tu cita, elige tu estilo &bull; Guadalajara
            </span>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4 py-8">
        <div class="max-w-md w-full bg-[#1F1F1F] border border-zinc-800 rounded-3xl p-6 sm:p-10 shadow-2xl">
            <div class="mb-6">
                <img src="{{ asset('images/barbergo/marca/logo-barbergo-gdl.png') }}" alt="BarberGo GDL" class="h-14 w-auto object-contain mb-3 drop-shadow-md">
                <div id="headerLogin">
                    <h1 class="text-2xl sm:text-3xl font-black uppercase text-white font-heading tracking-tight leading-none">
                        Iniciar Sesión
                    </h1>
                    <p class="text-xs text-zinc-400 font-sans mt-1">
                        Accede a tu cuenta para agendar o gestionar tus citas en Guadalajara.
                    </p>
                </div>
                <div id="headerRegistro" class="hidden">
                    <span class="text-xs uppercase font-bold tracking-widest text-red-500 font-heading">Regístrate en BarberGo</span>
                    <h1 class="text-2xl sm:text-3xl font-black uppercase text-white font-heading tracking-tight leading-none mt-0.5">
                        Crear Cuenta
                    </h1>
                    <p class="text-xs text-zinc-400 font-sans mt-1">
                        Crea tu cuenta gratis para agendar y recibir recordatorios por WhatsApp.
                    </p>
                </div>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-red-950/80 border border-red-600 text-red-200 text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- VISTA 1: INICIAR SESIÓN -->
            <div id="panelLogin">
                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs uppercase text-zinc-400 mb-1 font-heading font-bold">Correo Electrónico</label>
                        <input type="email" name="email" id="login_email" value="{{ old('email') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs uppercase text-zinc-400 mb-1 font-heading font-bold">Contraseña</label>
                        <input type="password" name="password" id="login_password" required maxlength="10" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl btn-primary font-black uppercase tracking-wider text-xs font-heading shadow-xl shadow-red-600/20 transition">
                        Ingresar a BarberGo GDL
                    </button>
                </form>

                <div class="my-5 flex items-center gap-2 text-xs text-zinc-500">
                    <div class="h-px bg-zinc-800 flex-grow"></div>
                    <span class="text-[11px] font-heading uppercase tracking-wider">O continúa con</span>
                    <div class="h-px bg-zinc-800 flex-grow"></div>
                </div>

                <a href="{{ route('auth.google') }}" class="w-full py-2.5 rounded-xl bg-white text-zinc-900 font-bold text-xs flex items-center justify-center gap-2 hover:bg-zinc-200 transition font-heading shadow">
                    <svg class="w-4 h-4" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    Continuar con Google
                </a>

                <p class="text-xs text-zinc-400 text-center mt-4">
                    ¿Eres cliente nuevo?
                    <button type="button" onclick="mostrarAuthPanel('registro')" class="text-red-500 hover:text-red-400 font-bold underline ml-1">
                        Regístrate aquí
                    </button>
                </p>

                <!-- Accesos Rápidos de Demostración -->
                <div class="mt-6 pt-4 border-t border-zinc-800">
                    <p class="text-[10px] uppercase text-zinc-400 mb-2 font-bold font-heading">Accesos Rápidos Demo (Contraseña: password):</p>
                    <div class="grid grid-cols-2 gap-2 text-[11px]">
                        <button type="button" onclick="fillDemo('dueno@softwarebarbers.com')" class="p-2 rounded-lg bg-[#0B0B0B] hover:bg-zinc-800 text-left border border-zinc-800 text-zinc-300">Dueño Software</button>
                        <button type="button" onclick="fillDemo('superadmin@barb01.com')" class="p-2 rounded-lg bg-[#0B0B0B] hover:bg-zinc-800 text-left border border-zinc-800 text-zinc-300">Superadmin (BARB01)</button>
                        <button type="button" onclick="fillDemo('barbero@barb01.com')" class="p-2 rounded-lg bg-[#0B0B0B] hover:bg-zinc-800 text-left border border-zinc-800 text-zinc-300">Barbero (BARB01)</button>
                        <button type="button" onclick="fillDemo('cliente@barb01.com')" class="p-2 rounded-lg bg-[#0B0B0B] hover:bg-zinc-800 text-left border border-zinc-800 text-zinc-300">Cliente (BARB01)</button>
                    </div>
                </div>
            </div>

            <!-- VISTA 2: REGISTRO DE CLIENTE NUEVO (oculta hasta dar clic en "Regístrate aquí") -->
            <div id="panelRegistro" class="hidden">
                <form action="{{ route('register.post') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs text-zinc-400 mb-1 font-heading font-semibold">Nombre Completo</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs text-zinc-400 mb-1 font-heading font-semibold">Correo Electrónico</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs text-zinc-400 mb-1 font-heading font-semibold">Teléfono WhatsApp (10 dígitos)</label>
                        <input type="tel" name="telefono" value="{{ old('telefono') }}" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Ingresa exactamente 10 dígitos numéricos (ej. 3310208143)" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" placeholder="Ej. 3310208143" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs text-zinc-400 mb-1 font-heading font-semibold">Contraseña (6-10)</label>
                            <input type="password" name="password" required minlength="6" maxlength="10" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                        </div>
                        <div>
                            <label class="block text-xs text-zinc-400 mb-1 font-heading font-semibold">Confirmar</label>
                            <input type="password" name="password_confirmation" required minlength="6" maxlength="10" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0B0B0B] border border-zinc-700 text-xs text-white focus:border-red-600 focus:outline-none transition">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl btn-primary font-black uppercase tracking-wider text-xs font-heading transition shadow-lg mt-2">
                        Crear Cuenta de Cliente
                    </button>
                </form>

                <p class="text-xs text-zinc-400 text-center mt-5">
                    ¿Ya tienes cuenta?
                    <button type="button" onclick="mostrarAuthPanel('login')" class="text-red-500 hover:text-red-400 font-bold underline ml-1">
                        Inicia sesión
                    </button>
                </p>
            </div>
        </div>
    </main>

    <footer class="p-4 border-t border-zinc-800 text-center text-xs text-zinc-400 bg-[#0B0B0B]">
        BarberGO GDL &bull; <strong class="text-zinc-200">Agenda tu cita, elige tu estilo &bull; Guadalajara</strong> &bull;
        <a href="{{ route('legal.terminos') }}" class="underline hover:text-white">Términos</a> &bull;
        <a href="{{ route('legal.privacidad') }}" class="underline hover:text-white">Privacidad</a>
    </footer>

    <script>
        function fillDemo(email) {
            mostrarAuthPanel('login');
            document.getElementById('login_email').value = email;
            document.getElementById('login_password').value = 'password';
        }

        function mostrarAuthPanel(modo) {
            const esRegistro = modo === 'registro';
            document.getElementById('panelLogin').classList.toggle('hidden', esRegistro);
            document.getElementById('headerLogin').classList.toggle('hidden', esRegistro);
            document.getElementById('panelRegistro').classList.toggle('hidden', !esRegistro);
            document.getElementById('headerRegistro').classList.toggle('hidden', !esRegistro);
        }

        @if(old('name'))
            mostrarAuthPanel('registro');
        @endif
    </script>
</body>
</html>