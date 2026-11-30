<?php

namespace Tests\Feature;

use App\Models\Barberia;
use App\Models\Servicio;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class U4IntegrationApiTest extends TestCase
{
    use RefreshDatabase;

    private Barberia $barberia;
    private User $dueno;
    private User $superadmin;
    private User $barbero;
    private User $cliente;
    private Servicio $servicio1;
    private Servicio $servicio2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->barberia = Barberia::create([
            'nombre' => 'BarberGO GDL Test',
            'codigo_invitacion' => 'BARB01',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonths(6),
            'telefono' => '3312345678',
            'direccion' => 'Av. Chapultepec 100, Guadalajara',
        ]);

        $this->dueno = User::create([
            'name' => 'Dueño Global',
            'email' => 'dueno@test.com',
            'password' => Hash::make('password'),
            'rol' => 'dueno_software',
            'activo' => true,
        ]);

        $this->superadmin = User::create([
            'name' => 'Admin Barbería',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'rol' => 'superadmin',
            'activo' => true,
            'barberia_id' => $this->barberia->id,
        ]);

        $this->barbero = User::create([
            'name' => 'Barbero Operador',
            'email' => 'barbero@test.com',
            'password' => Hash::make('password'),
            'rol' => 'admin',
            'activo' => true,
            'barberia_id' => $this->barberia->id,
        ]);

        $this->cliente = User::create([
            'name' => 'Cliente Final',
            'email' => 'cliente@test.com',
            'password' => Hash::make('password'),
            'rol' => 'cliente',
            'activo' => true,
            'barberia_id' => $this->barberia->id,
            'telefono' => '3311112222',
        ]);

        $this->servicio1 = Servicio::create([
            'barberia_id' => $this->barberia->id,
            'nombre' => 'Corte Fade',
            'precio' => 220,
            'duracion_minutos' => 30,
            'activo' => true,
        ]);

        $this->servicio2 = Servicio::create([
            'barberia_id' => $this->barberia->id,
            'nombre' => 'Barba Toalla Caliente',
            'precio' => 150,
            'duracion_minutos' => 30,
            'activo' => true,
        ]);
    }

    public function test_jwt_login_expiration_and_logout_revocation(): void
    {
        $res = $this->postJson('/api/v1/auth/login', [
            'email' => $this->cliente->email,
            'password' => 'password',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');

        $token = $res->json('data.token');
        $this->assertEquals(2, substr_count($token, '.'), 'El token debe ser un JWT válido de 3 segmentos.');

        // Acceso protegido con JWT
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $this->cliente->email);

        // Logout revoca el JWT
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        // El mismo JWT ya no debe funcionar
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Token expirado es rechazado con 401
        $expired = JwtService::generate($this->cliente, -60)['token'];
        $this->withHeader('Authorization', 'Bearer ' . $expired)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_admin_login_blocks_cliente_and_3_levels_of_authorization_work(): void
    {
        // Cliente no puede entrar por login administrativo
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => $this->cliente->email,
            'password' => 'password',
        ])->assertStatus(403);

        // Nivel 3 (Operador/Barbero) sí puede entrar y consultar usuarios, pero NO asignar roles
        $jwtOperador = JwtService::generate($this->barbero)['token'];
        $this->withHeader('Authorization', 'Bearer ' . $jwtOperador)
            ->getJson('/api/v1/usuarios')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer ' . $jwtOperador)
            ->patchJson("/api/v1/usuarios/{$this->cliente->id}/rol", ['rol' => 'admin'])
            ->assertStatus(403);

        // Nivel 2 (Superadmin) SÍ puede cambiar rol y desactivar cuenta dentro de su barbería
        $jwtSuperadmin = JwtService::generate($this->superadmin)['token'];
        $this->withHeader('Authorization', 'Bearer ' . $jwtSuperadmin)
            ->patchJson("/api/v1/usuarios/{$this->cliente->id}/activo", ['activo' => false])
            ->assertOk()
            ->assertJsonPath('data.activo', false);

        // Usuario desactivado no puede iniciar sesión
        $this->postJson('/api/v1/auth/login', [
            'email' => $this->cliente->email,
            'password' => 'password',
        ])->assertStatus(403);

        // Dashboard administrativo funciona con JWT
        $this->withHeader('Authorization', 'Bearer ' . $jwtSuperadmin)
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['nivel_usuario', 'resumen', 'citas_recientes', 'usuarios_recientes']]);
    }

    public function test_public_catalog_endpoints_work_without_authentication(): void
    {
        $this->getJson('/api/v1/public/barberia')
            ->assertOk()
            ->assertJsonPath('data.nombre', 'BarberGO GDL Test');

        $this->getJson('/api/v1/public/servicios')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/public/barberos')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_multi_service_booking_reschedule_and_notifications(): void
    {
        $jwtCliente = JwtService::generate($this->cliente)['token'];

        // Buscar próximo lunes (laborable)
        $fecha = now()->next(\Carbon\Carbon::MONDAY)->toDateString();

        // 1. Consultar disponibilidad para 2 servicios combinados (60 min)
        $disp = $this->withHeader('Authorization', 'Bearer ' . $jwtCliente)
            ->getJson("/api/v1/citas/disponibilidad?barbero_id={$this->barbero->id}&fecha={$fecha}&servicios_ids[]={$this->servicio1->id}&servicios_ids[]={$this->servicio2->id}");

        $disp->assertOk()
            ->assertJsonPath('data.duracion_total_minutos', 60)
            ->assertJsonPath('data.precio_total', 370);

        // 2. Reservar cita con 2 servicios
        $reserva = $this->withHeader('Authorization', 'Bearer ' . $jwtCliente)
            ->postJson('/api/v1/citas', [
                'barbero_id' => $this->barbero->id,
                'servicios_ids' => [$this->servicio1->id, $this->servicio2->id],
                'fecha' => $fecha,
                'hora_inicio' => '11:00',
            ]);

        $reserva->assertStatus(201)
            ->assertJsonPath('data.hora_fin', '12:00:00')
            ->assertJsonCount(2, 'data.servicios');

        $citaId = $reserva->json('data.id');

        // 3. Modificar / reprogramar la cita a las 14:00
        $this->withHeader('Authorization', 'Bearer ' . $jwtCliente)
            ->putJson("/api/v1/citas/{$citaId}", [
                'fecha' => $fecha,
                'hora_inicio' => '14:00',
                'servicios_ids' => [$this->servicio1->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.hora_inicio', '14:00:00')
            ->assertJsonPath('data.hora_fin', '14:30:00');

        // 4. Notificaciones del cliente
        $this->withHeader('Authorization', 'Bearer ' . $jwtCliente)
            ->getJson('/api/v1/cliente/notificaciones')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_cloudinary_external_image_upload_list_and_delete(): void
    {
        config()->set('services.cloudinary.cloud_name', 'demo_cloud');
        config()->set('services.cloudinary.api_key', '123456');
        config()->set('services.cloudinary.api_secret', 'secret_key');

        Http::fake([
            'https://api.cloudinary.com/v1_1/demo_cloud/image/upload' => Http::response([
                'secure_url' => 'https://res.cloudinary.com/demo_cloud/image/upload/v1/barbergo/test.jpg',
                'public_id' => 'barbergo/test_123',
                'format' => 'jpg',
                'bytes' => 12345,
            ], 200),
            'https://api.cloudinary.com/v1_1/demo_cloud/image/destroy' => Http::response([
                'result' => 'ok',
            ], 200),
        ]);

        $jwtSuperadmin = JwtService::generate($this->superadmin)['token'];
        $fakePng = UploadedFile::fake()->createWithContent(
            'corte.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );

        // Subir imagen asociada a servicio
        $upload = $this->withHeader('Authorization', 'Bearer ' . $jwtSuperadmin)
            ->post('/api/v1/imagenes', [
                'imagen' => $fakePng,
                'entidad_tipo' => 'servicio',
                'entidad_id' => $this->servicio1->id,
            ]);

        $upload->assertStatus(201)
            ->assertJsonPath('data.public_id', 'barbergo/test_123')
            ->assertJsonPath('data.url', 'https://res.cloudinary.com/demo_cloud/image/upload/v1/barbergo/test.jpg');

        $imgId = $upload->json('data.id');
        $this->assertEquals('barbergo/test_123', $this->servicio1->fresh()->imagen_public_id);

        // Consultar listado
        $this->withHeader('Authorization', 'Bearer ' . $jwtSuperadmin)
            ->getJson('/api/v1/imagenes')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Eliminar imagen en Cloudinary y BD
        $this->withHeader('Authorization', 'Bearer ' . $jwtSuperadmin)
            ->deleteJson("/api/v1/imagenes/{$imgId}")
            ->assertOk()
            ->assertJsonPath('data.cloudinary_result', 'ok');

        $this->assertNull($this->servicio1->fresh()->imagen_public_id);
    }
}
