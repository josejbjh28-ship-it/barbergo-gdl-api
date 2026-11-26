<?php

namespace Tests\Feature;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppChatbotTest extends TestCase
{
    use RefreshDatabase;

    private Barberia $barberia;
    private User $barbero;
    private User $cliente;
    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            '*' => Http::response(['status' => 'success', 'response' => ['message' => 'ok']], 200),
        ]);

        $this->barberia = Barberia::create([
            'nombre' => 'ARC FORT Barberia Oficial',
            'codigo_invitacion' => 'BARBER01',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
            'whatsapp_instancia' => 'barberia_test_instancia',
            'whatsapp_estado' => 'conectado',
        ]);

        $this->barbero = User::create([
            'name' => 'Diego Barber',
            'email' => 'diego@barberia.com',
            'telefono' => '3322211326',
            'password' => Hash::make('password'),
            'rol' => 'superadmin',
            'barberia_id' => $this->barberia->id,
            'whatsapp_instancia' => 'barbero_diego',
            'whatsapp_estado' => 'conectado',
        ]);

        $this->cliente = User::create([
            'name' => 'Brandon Cliente',
            'email' => 'brandon@cliente.com',
            'telefono' => '3311223344',
            'password' => Hash::make('password'),
            'rol' => 'cliente',
            'barberia_id' => $this->barberia->id,
        ]);

        $this->servicio = Servicio::create([
            'barberia_id' => $this->barberia->id,
            'nombre' => 'Corte Urbano & Fade',
            'precio' => 220.00,
            'duracion_minutos' => 45,
            'activo' => true,
        ]);
    }

    public function test_webhook_ignores_from_me_messages()
    {
        $payload = [
            'instance' => 'barberia_test_instancia',
            'data' => [
                'key' => [
                    'remoteJid' => '5213311223344@s.whatsapp.net',
                    'fromMe' => true,
                ],
                'message' => [
                    'conversation' => 'Mensaje enviado por el bot',
                ],
            ],
        ];

        $response = $this->postJson(route('api.webhook.whatsapp'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ignored', 'reason' => 'fromMe']);
    }

    public function test_webhook_ignores_group_messages()
    {
        $payload = [
            'instance' => 'barberia_test_instancia',
            'data' => [
                'key' => [
                    'remoteJid' => '1203630248593@g.us',
                    'fromMe' => false,
                ],
                'message' => [
                    'conversation' => 'Hola a todos en el grupo',
                ],
            ],
        ];

        $response = $this->postJson(route('api.webhook.whatsapp'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ignored', 'reason' => 'group_or_broadcast']);
    }

    public function test_webhook_welcomes_customer_with_web_booking_url()
    {
        $payload = [
            'instance' => 'barberia_test_instancia',
            'data' => [
                'key' => [
                    'remoteJid' => '5213311223344@s.whatsapp.net',
                    'fromMe' => false,
                ],
                'pushName' => 'Brandon',
                'message' => [
                    'conversation' => 'Hola, quiero informes',
                ],
            ],
        ];

        $response = $this->postJson(route('api.webhook.whatsapp'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'message' => 'Mensaje de bienvenida y enlace web enviado con éxito',
        ]);
    }

    public function test_recordatorios_command_runs_successfully()
    {
        // Crear cita para dentro de 30 minutos
        $ahora = now();
        $horaCita = $ahora->copy()->addMinutes(30)->format('H:i:s');

        $cita = Cita::create([
            'barberia_id' => $this->barberia->id,
            'cliente_id' => $this->cliente->id,
            'barbero_id' => $this->barbero->id,
            'servicio_id' => $this->servicio->id,
            'fecha' => $ahora->toDateString(),
            'hora_inicio' => $horaCita,
            'hora_fin' => $ahora->copy()->addMinutes(75)->format('H:i:s'),
            'estado' => 'confirmada',
            'recordatorio_enviado' => false,
        ]);

        $this->artisan('citas:recordatorios')
            ->expectsOutput('Se procesaron y enviaron 1 recordatorios de citas.')
            ->assertExitCode(0);

        $this->assertTrue($cita->fresh()->recordatorio_enviado);
    }
}
