<?php

namespace Tests\Feature;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\HorarioDisponible;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RestApiV1Test extends TestCase
{
    use RefreshDatabase;

    private Barberia $barberia;
    private User $superadmin;
    private User $cliente;
    private string $superadminToken;
    private string $clienteToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->barberia = Barberia::create([
            'nombre' => 'Barbershop API Testing',
            'codigo_invitacion' => 'APIB01',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        ]);

        $this->superadmin = User::create([
            'name' => 'Admin API',
            'email' => 'admin@api.com',
            'password' => Hash::make('password123'),
            'rol' => 'superadmin',
            'barberia_id' => $this->barberia->id,
        ]);

        $this->cliente = User::create([
            'name' => 'Cliente API',
            'email' => 'cliente@api.com',
            'password' => Hash::make('password123'),
            'rol' => 'cliente',
            'barberia_id' => $this->barberia->id,
        ]);

        $this->superadminToken = $this->superadmin->createToken('Superadmin Test')->plainTextToken;
        $this->clienteToken = $this->cliente->createToken('Cliente Test')->plainTextToken;
    }

    public function test_health_check_endpoint(): void
    {
        $response = $this->getJson('/api/v1/health');
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'OK',
                'api_version' => 'v1',
            ]);
    }

    public function test_api_login_y_obtener_token_sanctum(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@api.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'name', 'email', 'rol'],
                ],
            ]);
    }

    public function test_api_me_requiere_token_valido(): void
    {
        // Sin token -> 401
        $responseSinToken = $this->getJson('/api/v1/auth/me');
        $responseSinToken->assertStatus(401);

        // Con token -> 200
        $responseConToken = $this->withHeader('Authorization', 'Bearer ' . $this->clienteToken)
            ->getJson('/api/v1/auth/me');

        $responseConToken->assertStatus(200)
            ->assertJsonPath('data.email', 'cliente@api.com');
    }

    public function test_crud_servicios_api_con_autorizacion(): void
    {
        // 1. Crear servicio como Superadmin (201 Created)
        $responseStore = $this->withHeader('Authorization', 'Bearer ' . $this->superadminToken)
            ->postJson('/api/v1/servicios', [
                'nombre' => 'Corte Fade API',
                'descripcion' => 'Desvanecido profesional',
                'precio' => 250.00,
                'duracion_minutos' => 40,
            ]);

        $responseStore->assertStatus(201)
            ->assertJsonPath('data.nombre', 'Corte Fade API');

        $servicioId = $responseStore->json('data.id');

        // 2. Cliente consulta servicios (200 OK)
        $responseIndex = $this->withHeader('Authorization', 'Bearer ' . $this->clienteToken)
            ->getJson('/api/v1/servicios');

        $responseIndex->assertStatus(200)
            ->assertJsonPath('success', true);

        // 3. Superadmin actualiza servicio (200 OK)
        $responseUpdate = $this->withHeader('Authorization', 'Bearer ' . $this->superadminToken)
            ->putJson("/api/v1/servicios/{$servicioId}", [
                'precio' => 280.00,
            ]);

        $responseUpdate->assertStatus(200)
            ->assertJsonPath('data.precio', '280.00');

        $this->flushSession();
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // 4. Cliente no puede eliminar servicio (403 Forbidden)
        $responseDeleteForbidden = $this->withHeader('Authorization', 'Bearer ' . $this->clienteToken)
            ->deleteJson("/api/v1/servicios/{$servicioId}");

        $responseDeleteForbidden->assertStatus(403);

        $this->flushSession();
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // 5. Superadmin elimina servicio lógicamente (200 OK)
        $responseDelete = $this->withHeader('Authorization', 'Bearer ' . $this->superadminToken)
            ->deleteJson("/api/v1/servicios/{$servicioId}");

        $responseDelete->assertStatus(200);
        $this->assertSoftDeleted('servicios', ['id' => $servicioId]);
    }

    public function test_api_reservar_cita_y_cambiar_estado(): void
    {
        $servicio = Servicio::create([
            'barberia_id' => $this->barberia->id,
            'nombre' => 'Afeitado Clásico',
            'precio' => 150.00,
            'duracion_minutos' => 30,
            'activo' => true,
        ]);

        $manana = now()->addDay()->toDateString();
        $horario = HorarioDisponible::create([
            'barberia_id' => $this->barberia->id,
            'barbero_id' => $this->superadmin->id,
            'fecha' => $manana,
            'hora_inicio' => '11:00:00',
            'hora_fin' => '11:45:00',
            'disponible' => true,
        ]);

        // Cliente agenda cita vía API
        $responseCita = $this->withHeader('Authorization', 'Bearer ' . $this->clienteToken)
            ->postJson('/api/v1/citas', [
                'barbero_id' => $this->superadmin->id,
                'servicio_id' => $servicio->id,
                'horario_id' => $horario->id,
            ]);

        $responseCita->assertStatus(201)
            ->assertJsonPath('data.estado', 'pendiente');

        $citaId = $responseCita->json('data.id');

        $this->flushSession();
        \Illuminate\Support\Facades\Auth::forgetGuards();

        // Superadmin confirma la cita
        $responseEstado = $this->withHeader('Authorization', 'Bearer ' . $this->superadminToken)
            ->patchJson("/api/v1/citas/{$citaId}/estado", [
                'estado' => 'confirmada',
            ]);

        $responseEstado->assertStatus(200)
            ->assertJsonPath('data.estado', 'confirmada');
    }
}
