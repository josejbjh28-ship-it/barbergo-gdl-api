<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cita extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $table = 'citas';

    protected $fillable = [
        'barberia_id',
        'cliente_id',
        'barbero_id',
        'servicio_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'estado',
        'recordatorio_enviado',
    ];

    protected $casts = [
        'recordatorio_enviado' => 'boolean',
    ];

    public function cliente()
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    public function barbero()
    {
        return $this->belongsTo(User::class, 'barbero_id');
    }

    public function servicio()
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function servicios()
    {
        return $this->belongsToMany(Servicio::class, 'cita_servicio', 'cita_id', 'servicio_id')
            ->withPivot(['precio', 'duracion_minutos'])
            ->withTimestamps();
    }

    public function resena()
    {
        return $this->hasOne(Resena::class, 'cita_id');
    }
}
