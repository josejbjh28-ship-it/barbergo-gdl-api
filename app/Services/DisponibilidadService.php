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

    public static function asegurarHorariosPorDefecto(User $barbero): void
    {
        $diasExistentes = BarberoHorarioSemanal::where('barbero_id', $barbero->id)
            ->pluck('dia_semana')
            ->toArray();

        for ($dia = 0; $dia <= 6; $dia++) {
            if (!in_array($dia, $diasExistentes)) {
                BarberoHorarioSemanal::create([
                    'barberia_id' => $barbero->barberia_id,
                    'barbero_id' => $barbero->id,
                    'dia_semana' => $dia,
                    'hora_inicio' => '10:00:00',
                    'hora_fin' => '20:00:00',
                    'es_laborable' => ($dia !== 0),
                ]);
            }
        }
    }

    public static function obtenerTurnosDisponibles(User $barbero, string $fecha, Servicio $servicio): array
    {
        self::asegurarHorariosPorDefecto($barbero);

        $carbonFecha = Carbon::parse($fecha);
        $diaSemana = $carbonFecha->dayOfWeek;

        $reglaSemanal = BarberoHorarioSemanal::where('barbero_id', $barbero->id)
            ->where('dia_semana', $diaSemana)
            ->first();

        if (!$reglaSemanal || !$reglaSemanal->es_laborable) {
            return [];
        }

        $bloqueos = BarberoBloqueo::where('barbero_id', $barbero->id)
            ->where('fecha', $fecha)
            ->get();

        foreach ($bloqueos as $b) {

            if (is_null($b->hora_inicio) && is_null($b->hora_fin)) {
                return [];
            }
        }

        $citas = Cita::where('barbero_id', $barbero->id)
            ->where('fecha', $fecha)
            ->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])
            ->orderBy('hora_inicio')
            ->get(['hora_inicio', 'hora_fin']);

        $duracionMinutos = (int) $servicio->duracion_minutos;
        if ($duracionMinutos <= 0) {
            $duracionMinutos = 30;
        }

        $jornadaInicio = Carbon::parse($fecha . ' ' . $reglaSemanal->hora_inicio);
        $jornadaFin = Carbon::parse($fecha . ' ' . $reglaSemanal->hora_fin);

        if ($jornadaFin->lte($jornadaInicio)) {
            $jornadaFin = $jornadaInicio->copy()->addHours(10);
        }

        $ahora = now();

        if ($carbonFecha->isToday()) {
            $proximoDisponible = $ahora->copy()->addMinutes(5);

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

            if ($carbonFecha->isToday() && $slotActual->lt($ahora)) {
                $slotActual->addMinutes($pasoMinutos);
                continue;
            }

            $colisionCita = false;
            foreach ($citas as $c) {
                $citaIni = Carbon::parse($fecha . ' ' . $c->hora_inicio);
                $citaFin = Carbon::parse($fecha . ' ' . $c->hora_fin);

                if ($slotActual->lt($citaFin) && $slotFin->gt($citaIni)) {
                    $colisionCita = true;

                    if ($citaFin->gt($slotActual)) {
                        $slotActual = $citaFin->copy();
                    }
                    break;
                }
            }

            if ($colisionCita) {
                continue;
            }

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

            $turnos[] = [
                'inicio' => $slotActual->format('H:i'),
                'fin' => $slotFin->format('H:i'),
                'inicio_completo' => $slotActual->format('H:i:s'),
                'fin_completo' => $slotFin->format('H:i:s'),
                'label' => $slotActual->format('h:i A') . ' - ' . $slotFin->format('h:i A'),
            ];

            $slotActual->addMinutes($pasoMinutos);
        }

        return $turnos;
    }
}
