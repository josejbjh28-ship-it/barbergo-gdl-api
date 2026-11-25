<?php

namespace App\Http\Controllers;

use App\Models\Barberia;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if ($user->rol !== 'dueno_software' && $user->barberia_id) {
                if (!$user->barberia || !$user->barberia->estaActiva()) {
                    Auth::logout();
                    return back()->withErrors(['email' => 'Tu barbería está suspendida o su suscripción venció.']);
                }
            }

            $request->session()->regenerate();
            return $this->redirectByRole($user);
        }

        return back()->withErrors(['email' => 'Las credenciales ingresadas no son válidas.'])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'telefono' => ['nullable', 'string', 'max:25'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'telefono' => $data['telefono'] ?? null,
            'rol' => 'cliente',
            'barberia_id' => null,
        ]);

        Auth::login($user);
        return redirect()->route('cliente.vincular')->with('success', 'Cuenta creada. Ingresa el código de tu barbería.');
    }

    // Simulación/Callback Google OAuth (Todo registro Google crea SIEMPRE un CLIENTE)
    public function googleLoginDemo(Request $request)
    {
        $email = $request->input('google_email', 'cliente.google' . rand(100, 999) . '@gmail.com');
        $name = $request->input('google_name', 'Cliente Google');

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'google_id' => 'google_' . Str::random(12),
                'password' => Hash::make(Str::random(16)),
                'rol' => 'cliente',
                'barberia_id' => null,
            ]
        );

        Auth::login($user);
        return $this->redirectByRole($user);
    }

    public function showVincularCodigo()
    {
        $user = Auth::user();
        if ($user->rol !== 'cliente' || !is_null($user->barberia_id)) {
            return $this->redirectByRole($user);
        }
        return view('auth.vincular-codigo');
    }

    public function vincularCodigo(Request $request)
    {
        $request->validate([
            'codigo_invitacion' => ['required', 'string', 'size:6'],
        ]);

        $codigo = strtoupper(trim($request->codigo_invitacion));
        $barberia = Barberia::where('codigo_invitacion', $codigo)->first();

        if (!$barberia) {
            return back()->withErrors(['codigo_invitacion' => 'El código de invitación no existe. Verifica con tu barbero.']);
        }

        if (!$barberia->estaActiva()) {
            return back()->withErrors(['codigo_invitacion' => 'Esta barbería se encuentra suspendida o sin suscripción vigente.']);
        }

        $user = Auth::user();
        $user->barberia_id = $barberia->id;
        $user->save();

        return redirect()->route('cliente.inicio')->with('success', '¡Bienvenido a ' . $barberia->nombre . '!');
    }

    public function redirectByRole(User $user)
    {
        return match ($user->rol) {
            'dueno_software' => redirect()->route('dueno.dashboard'),
            'superadmin' => redirect()->route('superadmin.dashboard'),
            'admin' => redirect()->route('barbero.citas'),
            'cliente' => is_null($user->barberia_id)
                ? redirect()->route('cliente.vincular')
                : redirect()->route('cliente.inicio'),
            default => redirect()->route('login'),
        };
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
