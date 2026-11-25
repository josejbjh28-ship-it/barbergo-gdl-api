<?php

namespace Tests\Feature;

use App\Models\Barberia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use RefreshDatabase;

    private Barberia $barberiaActiva;
    private Barberia $barberiaSuspendida;
    private User $duenoSoftware;
    private User $superadmin;
    private User $barbero;
    private User $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->barberiaActiva = Barberia::create([
            'nombre' => 'Barbería Activa',
            'codigo_invitacion' => 'ACT001',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
            'direccion' => 'Calle Principal 123',
            'telefono' => '3311111111',
        ]);

        $this->barberiaSuspendida = Barberia::create([
            'nombre' => 'Barbería Suspendida',
            'codigo_invitacion' => 'SUS001',
            'estado' => 'suspendida',
            'fecha_vencimiento' => now()->subDay()->toDateString(),
            'direccion' => 'Calle Secundaria 456',
            'telefono' => '3322222222',
        ]);

        $this->duenoSoftware = User::create([
            'name' => 'Dueño Software',
            'email' => 'dueno@software.com',
            'password' => Hash::make('password'),
            'rol' => 'dueno_software',
            'barberia_id' => null,
        ]);

        $this->superadmin = User::create([
            'name' => 'Superadmin Activo',
            'email' => 'superadmin@activa.com',
            'password' => Hash::make('password'),
            'rol' => 'superadmin',
            'barberia_id' => $this->barberiaActiva->id,
        ]);

        $this->barbero = User::create([
            'name' => 'Barbero Activo',
            'email' => 'barbero@activa.com',
            'password' => Hash::make('password'),
            'rol' => 'admin',
            'barberia_id' => $this->barberiaActiva->id,
        ]);

        $this->cliente = User::create([
            'name' => 'Cliente Activo',
            'email' => 'cliente@activa.com',
            'password' => Hash::make('password'),
            'rol' => 'cliente',
            'barberia_id' => $this->barberiaActiva->id,
        ]);
    }

    public function test_login_exitoso_redirecciona_segun_rol_del_usuario(): void
    {
        // 1. Dueño Software -> /dueno/dashboard
        $response = $this->post('/login', [
            'email' => 'dueno@software.com',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dueno.dashboard'));

        $this->post('/logout');

        // 2. Superadmin -> /superadmin/dashboard
        $response = $this->post('/login', [
            'email' => 'superadmin@activa.com',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('superadmin.dashboard'));

        $this->post('/logout');

        // 3. Barbero -> /barbero/citas
        $response = $this->post('/login', [
            'email' => 'barbero@activa.com',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('barbero.citas'));

        $this->post('/logout');

        // 4. Cliente -> /cliente/inicio
        $response = $this->post('/login', [
            'email' => 'cliente@activa.com',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('cliente.inicio'));
    }

    public function test_rechaza_credenciales_invalidas(): void
    {
        $response = $this->post('/login', [
            'email' => 'cliente@activa.com',
            'password' => 'contraseña_equivocada',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_bloquea_acceso_si_la_barberia_esta_suspendida(): void
    {
        $superadminSuspendido = User::create([
            'name' => 'Superadmin Suspendido',
            'email' => 'admin@suspendida.com',
            'password' => Hash::make('password'),
            'rol' => 'superadmin',
            'barberia_id' => $this->barberiaSuspendida->id,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@suspendida.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registro_de_cliente_y_vinculacion_por_codigo(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nuevo Cliente Demo',
            'email' => 'nuevo.cliente@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'telefono' => '3312345678',
        ]);

        $response->assertRedirect(route('cliente.vincular'));
        $this->assertAuthenticated();

        $user = User::where('email', 'nuevo.cliente@test.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('cliente', $user->rol);
        $this->assertNull($user->barberia_id);

        // Vincular código
        $responseVinculo = $this->actingAs($user)->post('/vincular-barberia', [
            'codigo_invitacion' => 'ACT001',
        ]);

        $responseVinculo->assertRedirect(route('cliente.inicio'));
        $user->refresh();
        $this->assertEquals($this->barberiaActiva->id, $user->barberia_id);
    }
}
