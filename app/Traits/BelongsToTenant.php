<?php

namespace App\Traits;

use App\Models\Barberia;
use App\Models\Scopes\TenantScope;
use Illuminate\Support\Facades\Auth;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (Auth::hasUser() && Auth::user()->barberia_id && empty($model->barberia_id)) {
                $model->barberia_id = Auth::user()->barberia_id;
            }
        });
    }

    public function barberia()
    {
        return $this->belongsTo(Barberia::class, 'barberia_id');
    }
}
