<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'rol',
        'barberia_id',
        'telefono',
        'foto',
        'descripcion',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function barberia()
    {
        return $this->belongsTo(Barberia::class, 'barberia_id');
    }

    public function galeria()
    {
        return $this->hasMany(GaleriaBarbero::class, 'barbero_id');
    }

    public function resenasRecibidas()
    {
        return $this->hasMany(Resena::class, 'barbero_id');
    }

    public function promedioCalificacion(): float
    {
        return round($this->resenasRecibidas()->avg('calificacion') ?? 5.0, 1);
    }
}
