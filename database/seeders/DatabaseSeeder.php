<?php

namespace Database\Seeders;

use App\Models\Barberia;
use App\Models\HorarioDisponible;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Dueño del Software (No pertenece a ninguna barbería)
        User::firstOrCreate(
            ['email' => 'dueno@softwarebarbers.com'],
            [
                'name' => 'Dueño del Software ARC_FORT',
                'password' => Hash::make('password'),
                'rol' => 'dueno_software',
                'barberia_id' => null,
            ]
        );

        // 2. Barbería BarberGo GDL activa con código BARB01
        $barberia = Barberia::firstOrCreate(
            ['codigo_invitacion' => 'BARB01'],
            [
                'nombre' => 'BarberGo GDL',
                'estado' => 'activa',
                'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
                'direccion' => 'Guadalajara, Jalisco • Cobertura ZMG',
                'telefono' => '3310208143',
                'horarios' => 'Lunes a Sábado de 10:00 AM a 8:00 PM',
                'redes' => '@barbergogdl',
                'logo' => 'images/barbergo/marca/logo-barbergo-gdl.png',
                'color_primario' => '#0B0B0B',
                'color_secundario' => '#E10600',
            ]
        );

        // 3. Superadmin (Dueño de la barbería y también barbero)
        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin@barb01.com'],
            [
                'name' => 'Carlos "El Maestro" Méndez',
                'password' => Hash::make('password'),
                'rol' => 'superadmin',
                'barberia_id' => $barberia->id,
                'telefono' => '3311112222',
                'descripcion' => 'Fundador y especialista en Fade, navaja libre y diseño de barba.',
            ]
        );

        // 4. Barbero Empleado (Admin)
        $barbero = User::firstOrCreate(
            ['email' => 'barbero@barb01.com'],
            [
                'name' => 'Diego "Razor" Vargas',
                'password' => Hash::make('password'),
                'rol' => 'admin',
                'barberia_id' => $barberia->id,
                'telefono' => '3333334444',
                'descripcion' => 'Experto en cortes urbanos, freestyle y colorimetría.',
            ]
        );

        // 5. Cliente vinculado a BARB01
        User::firstOrCreate(
            ['email' => 'cliente@barb01.com'],
            [
                'name' => 'Brandon Jiménez',
                'password' => Hash::make('password'),
                'rol' => 'cliente',
                'barberia_id' => $barberia->id,
                'telefono' => '3355556666',
            ]
        );

        // Servicios oficiales BarberGo GDL
        $serviciosData = [
            [
                'nombre' => 'Corte de Cabello Clásico & Fade',
                'descripcion' => 'Desvanecido a navaja, cero o tijera con perfilado, lavado y peinado con cera mate.',
                'precio' => 220.00,
                'duracion_minutos' => 45,
                'imagen' => 'images/barbergo/servicios/corte-cabello.jpg',
            ],
            [
                'nombre' => 'Arreglo & Perfilado de Barba',
                'descripcion' => 'Ritual de barba con toalla caliente, ozono, aceites esenciales y delineado a navaja.',
                'precio' => 180.00,
                'duracion_minutos' => 30,
                'imagen' => 'images/barbergo/servicios/arreglo-barba.jpg',
            ],
            [
                'nombre' => 'Corte & Barba (Combo Completo)',
                'descripcion' => 'El paquete estelar: corte completo a tu estilo, ritual de barba y toalla aromatizada.',
                'precio' => 350.00,
                'duracion_minutos' => 60,
                'imagen' => 'images/barbergo/servicios/corte-y-barba.jpg',
            ],
            [
                'nombre' => 'Cuidado Personal & Facial',
                'descripcion' => 'Exfoliación facial profunda, mascarilla negra purificante y masaje relajante.',
                'precio' => 200.00,
                'duracion_minutos' => 35,
                'imagen' => 'images/barbergo/servicios/cuidado-personal.jpg',
            ],
            [
                'nombre' => 'Diseño de Corte & Freestyle',
                'descripcion' => 'Líneas artísticas urbanas, grecas y degradados personalizados con navaja libre.',
                'precio' => 250.00,
                'duracion_minutos' => 45,
                'imagen' => 'images/barbergo/servicios/diseno-corte.jpg',
            ],
            [
                'nombre' => 'Estilo Personalizado VIP',
                'descripcion' => 'Experiencia completa: corte de autor, diseño de barba, facial y peinado premium.',
                'precio' => 400.00,
                'duracion_minutos' => 60,
                'imagen' => 'images/barbergo/servicios/estilo-personalizado.jpg',
            ],
        ];

        foreach ($serviciosData as $s) {
            Servicio::updateOrCreate(
                ['barberia_id' => $barberia->id, 'nombre' => $s['nombre']],
                $s
            );
        }

        // Productos iniciales
        Producto::firstOrCreate(
            ['barberia_id' => $barberia->id, 'nombre' => 'Cera Matte Arcilla Fijación Fuerte'],
            ['descripcion' => 'Acabado natural sin brillo, ideal para textura diaria.', 'precio' => 260.00, 'stock' => 15]
        );
        Producto::firstOrCreate(
            ['barberia_id' => $barberia->id, 'nombre' => 'Peine Texturizador Carbono'],
            ['descripcion' => 'Antiestático resistente al calor.', 'precio' => 120.00, 'stock' => 20]
        );

        // Horarios disponibles de ejemplo para mañana
        $manana = now()->addDay()->toDateString();
        foreach ([$superadmin->id, $barbero->id] as $bId) {
            HorarioDisponible::firstOrCreate([
                'barberia_id' => $barberia->id,
                'barbero_id' => $bId,
                'fecha' => $manana,
                'hora_inicio' => '11:00:00',
            ], [
                'hora_fin' => '11:45:00',
                'disponible' => true,
            ]);
            HorarioDisponible::firstOrCreate([
                'barberia_id' => $barberia->id,
                'barbero_id' => $bId,
                'fecha' => $manana,
                'hora_inicio' => '12:00:00',
            ], [
                'hora_fin' => '12:45:00',
                'disponible' => true,
            ]);
        }
    }
}
