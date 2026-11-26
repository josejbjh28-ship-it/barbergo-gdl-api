<?php

namespace App\Console\Commands;

use App\Models\Cita;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class EnviarRecordatoriosCitasCommand extends Command
{
    protected $signature = 'citas:recordatorios';
    protected $description = 'Envía recordatorios por WhatsApp a clientes 30 minutos antes de su cita agendada';

    public function handle()
    {
        $hoy = now()->toDateString();
        $ahora = now();

        // Rango de ventana: citas que inician entre 25 y 35 minutos en el futuro
        $inicioVentana = $ahora->copy()->addMinutes(25)->format('H:i:s');
        $finVentana = $ahora->copy()->addMinutes(35)->format('H:i:s');

        $citas = Cita::where('fecha', $hoy)
            ->where('recordatorio_enviado', false)
            ->whereIn('estado', ['confirmada', 'en_proceso'])
            ->whereBetween('hora_inicio', [$inicioVentana, $finVentana])
            ->with(['cliente', 'barbero', 'servicio', 'barberia'])
            ->get();

        $enviados = 0;

        foreach ($citas as $cita) {
            $cliente = $cita->cliente;
            $barberia = $cita->barberia;
            $barbero = $cita->barbero;
            $servicio = $cita->servicio;

            if ($cliente && !empty($cliente->telefono)) {
                $instancia = $barberia->whatsapp_instancia ?: 'default';
                $horaFormato = substr($cita->hora_inicio, 0, 5);

                $mensaje = "⏰ *RECORDATORIO DE TU CITA EN 30 MINUTOS* 💈\n\n"
                         . "Hola {$cliente->name}, te recordamos que tu cita para *{$servicio->nombre}* con *{$barbero->name}* en *{$barberia->nombre}* comienza a las *{$horaFormato} hrs*.\n\n"
                         . "📍 ¡Te esperamos!";

                WhatsAppService::enviarTexto($cliente->telefono, $mensaje, $instancia);
            }

            $cita->recordatorio_enviado = true;
            $cita->save();
            $enviados++;
        }

        $this->info("Se procesaron y enviaron {$enviados} recordatorios de citas.");
        return 0;
    }
}
