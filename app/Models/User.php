<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'rol',
        'activo',
        'barberia_id',
        'telefono',
        'foto',
        'foto_public_id',
        'descripcion',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'activo' => 'boolean',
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

    public function promedioCalificacion(): ?float
    {
        $avg = $this->resenasRecibidas()->avg('calificacion');
        return $avg !== null ? round((float)$avg, 1) : null;
    }

    public function totalResenas(): int
    {
        return $this->resenasRecibidas()->count();
    }
}
