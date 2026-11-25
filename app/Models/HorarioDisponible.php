<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class HorarioDisponible extends Model
{
    use BelongsToTenant;

    protected $table = 'horarios_disponibles';

    protected $fillable = [
        'barberia_id',
        'barbero_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'disponible',
    ];

    protected $casts = [
        'disponible' => 'boolean',
    ];

    public function barbero()
    {
        return $this->belongsTo(User::class, 'barbero_id');
    }
}
