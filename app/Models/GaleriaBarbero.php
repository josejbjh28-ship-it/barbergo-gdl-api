<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class GaleriaBarbero extends Model
{
    use BelongsToTenant;

    protected $table = 'galerias_barberos';

    protected $fillable = [
        'barberia_id',
        'barbero_id',
        'archivo',
        'tipo',
    ];
}
