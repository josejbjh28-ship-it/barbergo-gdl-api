<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Resena extends Model
{
    use BelongsToTenant;

    protected $table = 'resenas';

    protected $fillable = [
        'barberia_id',
        'cita_id',
        'cliente_id',
        'barbero_id',
        'calificacion',
        'comentario',
    ];

    public function cliente()
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    public function barbero()
    {
        return $this->belongsTo(User::class, 'barbero_id');
    }
}
