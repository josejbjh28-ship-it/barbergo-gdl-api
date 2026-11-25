<?php

namespace Tests\Unit;

use App\Models\Barberia;
use App\Models\Cita;
use App\Models\Resena;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_promedio_calificacion_retorna_null_cuando_no_tiene_resenas(): void
    {
        $barberia = Barberia::create([
            'nombre' => 'Barbería Test Unit',
            'codigo_invitacion' => 'UNIT01',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonth()->toDateString(),
        ]);

        $barbero = User::create([
            'name' => 'Barbero Nuevo',
            'email' => 'nuevo@barbero.com',
            'password' => Hash::make('password'),
            'rol' => 'admin',
            'barberia_id' => $barberia->id,
        ]);

        // Sin reseñas, debe retornar NULL (no 5.0 artificial)
        $this->assertNull($barbero->promedioCalificacion());
        $this->assertEquals(0, $barbero->totalResenas());
    }

    public function test_calcula_promedio_calificacion_real_correctamente(): void
    {
        $barberia = Barberia::create([
            'nombre' => 'Barbería Test Unit 2',
            'codigo_invitacion' => 'UNIT02',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonth()->toDateString(),
        ]);

        $barbero = User::create([
            'name' => 'Barbero Estrella',
            'email' => 'estrella@barbero.com',
            'password' => Hash::make('password'),
            'rol' => 'admin',
            'barberia_id' => $barberia->id,
        ]);

        $cliente = User::create([
            'name' => 'Cliente Reseña',
            'email' => 'cliente@resena.com',
            'password' => Hash::make('password'),
            'rol' => 'cliente',
            'barberia_id' => $barberia->id,
        ]);

        $servicio = Servicio::create([
            'barberia_id' => $barberia->id,
            'nombre' => 'Corte Unit',
            'precio' => 200,
            'duracion_minutos' => 30,
        ]);

        $cita1 = Cita::create([
            'barberia_id' => $barberia->id,
            'cliente_id' => $cliente->id,
            'barbero_id' => $barbero->id,
            'servicio_id' => $servicio->id,
            'fecha' => now()->toDateString(),
            'hora_inicio' => '10:00:00',
            'hora_fin' => '10:30:00',
            'estado' => 'completada',
        ]);

        $cita2 = Cita::create([
            'barberia_id' => $barberia->id,
            'cliente_id' => $cliente->id,
            'barbero_id' => $barbero->id,
            'servicio_id' => $servicio->id,
            'fecha' => now()->toDateString(),
            'hora_inicio' => '11:00:00',
            'hora_fin' => '11:30:00',
            'estado' => 'completada',
        ]);

        Resena::create([
            'barberia_id' => $barberia->id,
            'cita_id' => $cita1->id,
            'cliente_id' => $cliente->id,
            'barbero_id' => $barbero->id,
            'calificacion' => 5,
            'comentario' => 'Excelente servicio',
        ]);

        Resena::create([
            'barberia_id' => $barberia->id,
            'cita_id' => $cita2->id,
            'cliente_id' => $cliente->id,
            'barbero_id' => $barbero->id,
            'calificacion' => 4,
            'comentario' => 'Muy buen corte',
        ]);

        $barbero->refresh();
        $this->assertEquals(4.5, $barbero->promedioCalificacion());
        $this->assertEquals(2, $barbero->totalResenas());
    }
}
