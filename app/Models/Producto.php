<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use BelongsToTenant;

    protected $table = 'productos';

    protected $fillable = [
        'barberia_id',
        'nombre',
        'descripcion',
        'precio',
        'stock',
        'imagen',
    ];
}
