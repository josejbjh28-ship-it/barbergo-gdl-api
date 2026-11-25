<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Barberia extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'barberias';

    protected $fillable = [
        'nombre',
        'codigo_invitacion',
        'estado',
        'fecha_vencimiento',
        'direccion',
        'telefono',
        'horarios',
        'redes',
        'logo',
        'color_primario',
        'color_secundario',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'barberia_id');
    }

    public function estaActiva(): bool
    {
        if ($this->estado !== 'activa') {
            return false;
        }
        return Carbon::now()->startOfDay()->lte($this->fecha_vencimiento);
    }
}
