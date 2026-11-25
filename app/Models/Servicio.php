<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    use BelongsToTenant;

    protected $table = 'servicios';

    protected $fillable = [
        'barberia_id',
        'nombre',
        'descripcion',
        'precio',
        'duracion_minutos',
    ];
}
