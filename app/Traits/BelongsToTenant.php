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
            $user = (request()->bearerToken() ? Auth::guard('sanctum')->user() : null) ?? Auth::user();
            if ($user && $user->barberia_id && empty($model->barberia_id)) {
                $model->barberia_id = $user->barberia_id;
            }
        });
    }

    public function barberia()
    {
        return $this->belongsTo(Barberia::class, 'barberia_id');
    }
}
