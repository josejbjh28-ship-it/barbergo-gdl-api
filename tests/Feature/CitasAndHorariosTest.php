<?php

namespace Tests\Feature;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\HorarioDisponible;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CitasAndHorariosTest extends TestCase
{
    use RefreshDatabase;

    private Barberia $barberia;
    private User $barbero;
    private User $cliente;
    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->barberia = Barberia::create([
            'nombre' => 'Barbería Test Citas',
            'codigo_invitacion' => 'TEST01',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonths(3)->toDateString(),
        ]);

        $this->barbero = User::create([
            'name' => 'Barbero Hugo',
            'email' => 'hugo@barberia.com',
            'password' => Hash::make('password'),
            'rol' => 'admin',
            'barberia_id' => $this->barberia->id,
        ]);

        $this->cliente = User::create([
            'name' => 'Cliente Paco',
            'email' => 'paco@cliente.com',
            'password' => Hash::make('password'),
            'rol' => 'cliente',
            'barberia_id' => $this->barberia->id,
        ]);

        $this->servicio = Servicio::create([
            'barberia_id' => $this->barberia->id,
            'nombre' => 'Corte Fade Clásico',
            'precio' => 200,
            'duracion_minutos' => 45,
            'activo' => true,
        ]);
    }

    public function test_previene_horarios_duplicados_o_solapados(): void
    {
        $manana = now()->addDay()->toDateString();

        // 1. Crear primer horario válido: 10:00 a 11:00
        $response1 = $this->actingAs($this->barbero)->post(route('barbero.horarios.store'), [
            'fecha' => $manana,
            'hora_inicio' => '10:00',
            'hora_fin' => '11:00',
        ]);
        $response1->assertSessionHas('success');
        $this->assertDatabaseHas('horarios_disponibles', [
            'barbero_id' => $this->barbero->id,
            'fecha' => $manana,
            'hora_inicio' => '10:00:00',
        ]);

        // 2. Intentar registrar horario que se solapa: 10:30 a 11:30
        $response2 = $this->actingAs($this->barbero)->post(route('barbero.horarios.store'), [
            'fecha' => $manana,
            'hora_inicio' => '10:30',
            'hora_fin' => '11:30',
        ]);
        $response2->assertSessionHasErrors('hora_inicio');
    }

    public function test_reservacion_de_cita_concurrente_y_liberacion_por_cancelacion(): void
    {
        $manana = now()->addDay()->toDateString();

        $horario = HorarioDisponible::create([
            'barberia_id' => $this->barberia->id,
            'barbero_id' => $this->barbero->id,
            'fecha' => $manana,
            'hora_inicio' => '15:00:00',
            'hora_fin' => '16:00:00',
            'disponible' => true,
        ]);

        // Cliente reserva
        $response = $this->actingAs($this->cliente)->post(route('cliente.agendar.store'), [
            'barbero_id' => $this->barbero->id,
            'servicio_id' => $this->servicio->id,
            'horario_id' => $horario->id,
        ]);

        $response->assertRedirect(route('cliente.citas'));
        $horario->refresh();
        $this->assertFalse($horario->disponible);

        $cita = Cita::where('cliente_id', $this->cliente->id)->first();
        $this->assertNotNull($cita);
        $this->assertEquals('confirmada', $cita->estado);

        // Cancelar cita libera el horario
        $responseCancela = $this->actingAs($this->cliente)->post(route('cliente.citas.cancelar', $cita->id));
        $responseCancela->assertSessionHas('success');

        $cita->refresh();
        $horario->refresh();
        $this->assertEquals('cancelada', $cita->estado);
        $this->assertTrue($horario->disponible);
    }

    public function test_valida_transiciones_de_estado_en_citas(): void
    {
        $manana = now()->addDay()->toDateString();

        $cita = Cita::create([
            'barberia_id' => $this->barberia->id,
            'cliente_id' => $this->cliente->id,
            'barbero_id' => $this->barbero->id,
            'servicio_id' => $this->servicio->id,
            'fecha' => $manana,
            'hora_inicio' => '12:00:00',
            'hora_fin' => '13:00:00',
            'estado' => 'completada', // Estado final
        ]);

        // Intentar regresar una cita completada a 'pendiente' debe rechazarse
        $response = $this->actingAs($this->barbero)->post(route('barbero.citas.estado', $cita->id), [
            'estado' => 'pendiente',
        ]);

        $response->assertSessionHasErrors('error');
        $cita->refresh();
        $this->assertEquals('completada', $cita->estado);
    }
}
