<?php

namespace Tests\Feature;

use App\Models\Barberia;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Barberia $barberiaA;
    private Barberia $barberiaB;
    private User $superadminA;
    private User $superadminB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->barberiaA = Barberia::create([
            'nombre' => 'Barbería Alfa',
            'codigo_invitacion' => 'ALFA01',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        ]);

        $this->barberiaB = Barberia::create([
            'nombre' => 'Barbería Beta',
            'codigo_invitacion' => 'BETA01',
            'estado' => 'activa',
            'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        ]);

        $this->superadminA = User::create([
            'name' => 'Admin Alfa',
            'email' => 'admin@alfa.com',
            'password' => Hash::make('password'),
            'rol' => 'superadmin',
            'barberia_id' => $this->barberiaA->id,
        ]);

        $this->superadminB = User::create([
            'name' => 'Admin Beta',
            'email' => 'admin@beta.com',
            'password' => Hash::make('password'),
            'rol' => 'superadmin',
            'barberia_id' => $this->barberiaB->id,
        ]);
    }

    public function test_tenant_scope_aisla_servicios_entre_barberias(): void
    {
        // Servicio de Alfa
        Servicio::create([
            'barberia_id' => $this->barberiaA->id,
            'nombre' => 'Corte Alfa Exclusivo',
            'precio' => 200,
            'duracion_minutos' => 30,
        ]);

        // Servicio de Beta
        Servicio::create([
            'barberia_id' => $this->barberiaB->id,
            'nombre' => 'Corte Beta VIP',
            'precio' => 350,
            'duracion_minutos' => 45,
        ]);

        // Consulta autenticada como Admin Alfa
        $this->actingAs($this->superadminA);
        $serviciosAlfa = Servicio::all();

        $this->assertCount(1, $serviciosAlfa);
        $this->assertEquals('Corte Alfa Exclusivo', $serviciosAlfa->first()->nombre);
        $this->assertFalse($serviciosAlfa->contains('nombre', 'Corte Beta VIP'));

        // Consulta autenticada como Admin Beta
        $this->actingAs($this->superadminB);
        $serviciosBeta = Servicio::all();

        $this->assertCount(1, $serviciosBeta);
        $this->assertEquals('Corte Beta VIP', $serviciosBeta->first()->nombre);
        $this->assertFalse($serviciosBeta->contains('nombre', 'Corte Alfa Exclusivo'));
    }

    public function test_superadmin_no_puede_eliminar_productos_de_otra_barberia(): void
    {
        $productoBeta = Producto::create([
            'barberia_id' => $this->barberiaB->id,
            'nombre' => 'Cera Fijadora Beta',
            'precio' => 150,
            'stock' => 10,
        ]);

        // Admin Alfa intenta borrar producto de Beta
        $response = $this->actingAs($this->superadminA)
            ->delete(route('superadmin.productos.destroy', $productoBeta->id));

        $response->assertStatus(404);
        $this->assertDatabaseHas('productos', ['id' => $productoBeta->id, 'deleted_at' => null]);
    }
}
