<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappSesion extends Model
{
    protected $table = 'whatsapp_sesiones';

    protected $fillable = [
        'telefono',
        'barberia_id',
        'paso',
        'datos_temporales',
    ];

    protected $casts = [
        'datos_temporales' => 'array', // Convierte el JSON automáticamente a array de PHP
    ];

    public function barberia()
    {
        return $this->belongsTo(Barberia::class, 'barberia_id');
    }
}