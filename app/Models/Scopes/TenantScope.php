<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user() ?? (request()->bearerToken() ? Auth::guard('sanctum')->user() : null);
        if ($user) {
            if ($user->rol !== 'dueno_software' && $user->barberia_id !== null) {
                $builder->where($model->getTable() . '.barberia_id', $user->barberia_id);
            }
        }
    }
}
