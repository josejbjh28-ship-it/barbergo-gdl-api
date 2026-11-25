<?php

namespace App\Services;

use App\Models\BarberoBloqueo;
use App\Models\BarberoHorarioSemanal;
use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Carbon\Carbon;

class DisponibilidadService
{
    /**
     * Inicializa los horarios semanales por defecto (Lunes a Sábado 10:00 a 20:00, Domingo descanso) si no existen.
     */
    public static function asegurarHorariosPorDefecto(User $barbero): void
    {
        $diasExistentes = BarberoHorarioSemanal::where('barbero_id', $barbero->id)
            ->pluck('dia_semana')
            ->toArray();

        // 1=Lunes .. 6=Sábado, 0=Domingo
        for ($dia = 0; $dia <= 6; $dia++) {
            if (!in_array($dia, $diasExistentes)) {
                BarberoHorarioSemanal::create([
                    'barberia_id' => $barbero->barberia_id,
                    'barbero_id' => $barbero->id,
                    'dia_semana' => $dia,
                    'hora_inicio' => '10:00:00',
                    'hora_fin' => '20:00:00',
                    'es_laborable' => ($dia !== 0), // Domingo descansa por defecto
                ]);
            }
        }
    }

    /**
     * Calcula los turnos u horarios disponibles para un barbero en una fecha dada,
     * adaptados a la duración exacta del servicio seleccionado y respetando citas previas.
     *
     * @param User $barbero
     * @param string $fecha YYYY-MM-DD
     * @param Servicio $servicio
     * @return array Lista de turnos disponibles: [ ['inicio' => '12:00', 'fin' => '13:00', 'inicio_completo' => '12:00:00', 'fin_completo' => '13:00:00'], ... ]
     */
    public static function obtenerTurnosDisponibles(User $barbero, string $fecha, Servicio $servicio): array
    {
        self::asegurarHorariosPorDefecto($barbero);

        $carbonFecha = Carbon::parse($fecha);
        $diaSemana = $carbonFecha->dayOfWeek; // 0=Domingo, 1=Lunes, ..., 6=Sábado

        // 1. Verificar si el barbero trabaja este día de la semana
        $reglaSemanal = BarberoHorarioSemanal::where('barbero_id', $barbero->id)
            ->where('dia_semana', $diaSemana)
            ->first();

        if (!$reglaSemanal || !$reglaSemanal->es_laborable) {
            return []; // El barbero descansa este día de la semana
        }

        // 2. Verificar bloqueos de fecha completa o rangos de descanso
        $bloqueos = BarberoBloqueo::where('barbero_id', $barbero->id)
            ->where('fecha', $fecha)
            ->get();

        foreach ($bloqueos as $b) {
            // Si hora_inicio y hora_fin son nulas, descansa el día completo
            if (is_null($b->hora_inicio) && is_null($b->hora_fin)) {
                return [];
            }
        }

        // 3. Obtener todas las citas activas de este barbero en la fecha
        $citas = Cita::where('barbero_id', $barbero->id)
            ->where('fecha', $fecha)
            ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
            ->orderBy('hora_inicio')
            ->get(['hora_inicio', 'hora_fin']);

        $duracionMinutos = (int) $servicio->duracion_minutos;
        if ($duracionMinutos <= 0) {
            $duracionMinutos = 30; // fallback seguro
        }

        $jornadaInicio = Carbon::parse($fecha . ' ' . $reglaSemanal->hora_inicio);
        $jornadaFin = Carbon::parse($fecha . ' ' . $reglaSemanal->hora_fin);
        // Si el barbero configuró una hora de fin menor o igual a la de inicio, aseguramos margen
        if ($jornadaFin->lte($jornadaInicio)) {
            $jornadaFin = $jornadaInicio->copy()->addHours(10);
        }

        // Hora local actual
        $ahora = now();

        // Si la fecha es hoy, el punto de partida no puede ser una hora que ya pasó.
        // Redondeamos hacia adelante al próximo múltiplo de 5 o 10 minutos con margen de preparación (mínimo 5 min).
        if ($carbonFecha->isToday()) {
            $proximoDisponible = $ahora->copy()->addMinutes(5);
            // Redondear hacia arriba al siguiente múltiplo de 5 minutos
            $minuto = (int) $proximoDisponible->format('i');
            $resto = $minuto % 5;
            if ($resto > 0) {
                $proximoDisponible->addMinutes(5 - $resto);
            }
            $proximoDisponible->second(0);

            if ($proximoDisponible->gt($jornadaInicio)) {
                $jornadaInicio = $proximoDisponible;
            }
        }

        $turnos = [];
        $slotActual = $jornadaInicio->copy();
        $pasoMinutos = 15;

        while ($slotActual->copy()->addMinutes($duracionMinutos)->lte($jornadaFin)) {
            $slotFin = $slotActual->copy()->addMinutes($duracionMinutos);

            // Comprobar si ya pasó respecto a la hora actual de hoy
            if ($carbonFecha->isToday() && $slotActual->lt($ahora)) {
                $slotActual->addMinutes($pasoMinutos);
                continue;
            }

            // Comprobar colisión con citas existentes
            $colisionCita = false;
            foreach ($citas as $c) {
                $citaIni = Carbon::parse($fecha . ' ' . $c->hora_inicio);
                $citaFin = Carbon::parse($fecha . ' ' . $c->hora_fin);

                // Hay solape si slotActual < citaFin && slotFin > citaIni
                if ($slotActual->lt($citaFin) && $slotFin->gt($citaIni)) {
                    $colisionCita = true;
                    // Saltamos exactamente al término de la cita para que el próximo turno empiece de inmediato
                    if ($citaFin->gt($slotActual)) {
                        $slotActual = $citaFin->copy();
                    }
                    break;
                }
            }

            if ($colisionCita) {
                continue;
            }

            // Comprobar colisión con bloqueos parciales del barbero
            $colisionBloqueo = false;
            foreach ($bloqueos as $b) {
                if ($b->hora_inicio && $b->hora_fin) {
                    $bIni = Carbon::parse($fecha . ' ' . $b->hora_inicio);
                    $bFin = Carbon::parse($fecha . ' ' . $b->hora_fin);

                    if ($slotActual->lt($bFin) && $slotFin->gt($bIni)) {
                        $colisionBloqueo = true;
                        if ($bFin->gt($slotActual)) {
                            $slotActual = $bFin->copy();
                        }
                        break;
                    }
                }
            }

            if ($colisionBloqueo) {
                continue;
            }

            // El turno está completamente libre
            $turnos[] = [
                'inicio' => $slotActual->format('H:i'),
                'fin' => $slotFin->format('H:i'),
                'inicio_completo' => $slotActual->format('H:i:s'),
                'fin_completo' => $slotFin->format('H:i:s'),
                'label' => $slotActual->format('h:i A') . ' - ' . $slotFin->format('h:i A'),
            ];

            // Avanzar al siguiente paso (o al fin del servicio)
            $slotActual->addMinutes($pasoMinutos);
        }

        return $turnos;
    }
}
