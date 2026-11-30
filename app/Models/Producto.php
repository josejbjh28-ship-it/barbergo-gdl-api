<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $table = 'productos';

    protected $fillable = [
        'barberia_id',
        'nombre',
        'descripcion',
        'precio',
        'stock',
        'imagen',
        'imagen_public_id',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'precio' => 'decimal:2',
        'stock' => 'integer',
    ];
}
