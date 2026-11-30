<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Servicio extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $table = 'servicios';

    protected $fillable = [
        'barberia_id',
        'nombre',
        'descripcion',
        'precio',
        'duracion_minutos',
        'imagen',
        'imagen_public_id',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'precio' => 'decimal:2',
        'duracion_minutos' => 'integer',
    ];

    public function citas()
    {
        return $this->hasMany(Cita::class, 'servicio_id');
    }
}
