<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImagenExterna extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $table = 'imagenes_externas';

    protected $fillable = [
        'barberia_id',
        'user_id',
        'entidad_tipo',
        'entidad_id',
        'url',
        'public_id',
        'proveedor',
        'formato',
        'bytes',
    ];

    protected $casts = [
        'bytes' => 'integer',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
