<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarberoHorarioSemanal extends Model
{
    protected $table = 'barbero_horarios_semanales';

    protected $fillable = [
        'barberia_id',
        'barbero_id',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'es_laborable',
    ];

    protected $casts = [
        'dia_semana' => 'integer',
        'es_laborable' => 'boolean',
    ];

    public function barbero()
    {
        return $this->belongsTo(User::class, 'barbero_id');
    }

    public function barberia()
    {
        return $this->belongsTo(Barberia::class, 'barberia_id');
    }

    public static function nombresDias(): array
    {
        return [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            0 => 'Domingo',
        ];
    }
}
