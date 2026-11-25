<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarberoBloqueo extends Model
{
    protected $table = 'barbero_bloqueos';

    protected $fillable = [
        'barberia_id',
        'barbero_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'motivo',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function barbero()
    {
        return $this->belongsTo(User::class, 'barbero_id');
    }

    public function barberia()
    {
        return $this->belongsTo(Barberia::class, 'barberia_id');
    }
}
