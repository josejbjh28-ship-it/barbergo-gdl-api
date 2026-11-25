<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Urbano | BARBER SHOP - ARC_FORT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes barberSpin {
            0% { background-position: 0 0; }
            100% { background-position: 0 60px; }
        }
        .barber-pole {
            width: 26px;
            height: 110px;
            border-radius: 14px;
            border: 3px solid #d4d4d8;
            background: repeating-linear-gradient(
                -45deg,
                #DC2626 0px,
                #DC2626 10px,
                #ffffff 10px,
                #ffffff 20px,
                #1d4ed8 20px,
                #1d4ed8 30px,
                #ffffff 30px,
                #ffffff 40px
            );
            background-size: 60px 60px;
            animation: barberSpin 1.4s linear infinite;
            box-shadow: 0 0 20px rgba(220, 38, 38, 0.5);
        }
        .urban-title {
            text-shadow: 0 0 18px rgba(220, 38, 38, 0.85);
        }
    </style>
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 flex flex-col justify-between">
    <header class="p-4 border-b border-zinc-900 text-center">
        <span class="text-xs uppercase tracking-widest text-zinc-500">Plataforma SaaS Multi-Barbería • Creado por ARC-FORT</span>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="max-w-4xl w-full grid grid-cols-1 md:grid-cols-2 gap-8 bg-zinc-900/90 border border-zinc-800 rounded-2xl p-6 md:p-10 shadow-2xl">
            <!-- Columna Izquierda: Branding + Login -->
            <div>
                <div class="flex items-center gap-4 mb-6">
                    <div class="barber-pole"></div>
                    <div>
                        <h1 class="text-4xl font-black tracking-tighter text-red-600 urban-title uppercase">BARBER SHOP</h1>
                        <p class="text-xs text-zinc-400 tracking-widest uppercase mt-1">Sistema Profesional de Citas</p>
                    </div>
                </div>

                @if($errors->any())
                    <div class="mb-4 p-3 rounded bg-red-950 border border-red-600 text-red-200 text-xs">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs uppercase text-zinc-400 mb-1">Correo Electrónico</label>
                        <input type="email" name="email" id="login_email" required class="w-full px-3 py-2.5 rounded-lg bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs uppercase text-zinc-400 mb-1">Contraseña</label>
                        <input type="password" name="password" id="login_password" required class="w-full px-3 py-2.5 rounded-lg bg-zinc-950 border border-zinc-700 focus:border-red-600 focus:outline-none">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-red-600 hover:bg-red-700 font-bold uppercase tracking-wider transition">
                        Iniciar Sesión
                    </button>
                </form>

                <div class="my-4 flex items-center gap-2 text-xs text-zinc-500">
                    <div class="h-px bg-zinc-800 flex-grow"></div>
                    <span>O CONTINÚA CON</span>
                    <div class="h-px bg-zinc-800 flex-grow"></div>
                </div>

                <form action="{{ route('auth.google.demo') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-white text-zinc-900 font-bold text-sm flex items-center justify-center gap-2 hover:bg-zinc-200 transition">
                        <span>G</span> Registrarse / Entrar con Google (Cliente)
                    </button>
                </form>

                <!-- Accesos Rápidos de Demostración -->
                <div class="mt-6 pt-4 border-t border-zinc-800">
                    <p class="text-[11px] uppercase text-zinc-400 mb-2 font-bold">Accesos Rápidos Demo (Contraseña: password):</p>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <button type="button" onclick="fillDemo('dueno@softwarebarbers.com')" class="p-2 rounded bg-zinc-800 hover:bg-zinc-700 text-left">Dueño Software</button>
                        <button type="button" onclick="fillDemo('superadmin@barb01.com')" class="p-2 rounded bg-zinc-800 hover:bg-zinc-700 text-left">Superadmin (BARB01)</button>
                        <button type="button" onclick="fillDemo('barbero@barb01.com')" class="p-2 rounded bg-zinc-800 hover:bg-zinc-700 text-left">Barbero (BARB01)</button>
                        <button type="button" onclick="fillDemo('cliente@barb01.com')" class="p-2 rounded bg-zinc-800 hover:bg-zinc-700 text-left">Cliente (BARB01)</button>
                    </div>
                </div>
            </div>

            <!-- Columna Derecha: Registro de Cliente Nuevo -->
            <div class="border-t md:border-t-0 md:border-l border-zinc-800 pt-6 md:pt-0 md:pl-8 flex flex-col justify-center">
                <h2 class="text-xl font-bold text-white mb-1">¿Eres Cliente Nuevo?</h2>
                <p class="text-xs text-zinc-400 mb-4">Crea tu cuenta gratis y vincula el código de 6 caracteres de tu barbería.</p>

                <form action="{{ route('register.post') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs text-zinc-400 mb-1">Nombre Completo</label>
                        <input type="text" name="name" required class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700">
                    </div>
                    <div>
                        <label class="block text-xs text-zinc-400 mb-1">Correo Electrónico</label>
                        <input type="email" name="email" required class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700">
                    </div>
                    <div>
                        <label class="block text-xs text-zinc-400 mb-1">Teléfono (WhatsApp)</label>
                        <input type="text" name="telefono" class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs text-zinc-400 mb-1">Contraseña</label>
                            <input type="password" name="password" required class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700">
                        </div>
                        <div>
                            <label class="block text-xs text-zinc-400 mb-1">Confirmar</label>
                            <input type="password" name="password_confirmation" required class="w-full px-3 py-2 rounded-lg bg-zinc-950 border border-zinc-700">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-lg bg-zinc-800 hover:bg-red-600 text-white font-bold text-sm uppercase transition">
                        Crear Cuenta de Cliente
                    </button>
                </form>
            </div>
        </div>
    </main>

    <footer class="p-4 border-t border-zinc-900 text-center text-xs text-zinc-500">
        Hecho por <strong class="text-red-500">ARC_FORT</strong> &bull; Creado por <strong class="text-red-500">ARC-FORT</strong> &bull;
        <a href="{{ route('legal.terminos') }}" class="underline">Términos</a> &bull;
        <a href="{{ route('legal.privacidad') }}" class="underline">Privacidad</a>
    </footer>

    <script>
        function fillDemo(email) {
            document.getElementById('login_email').value = email;
            document.getElementById('login_password').value = 'password';
        }
    </script>
</body>
</html>
