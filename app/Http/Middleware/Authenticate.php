<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    // En rutas API o JSON retornamos null (401 JSON); en rutas web redirigimos al login.
    protected function redirectTo($request)
    {
        if (! $request->expectsJson() && ! $request->is('api/*')) {
            return route('login');
        }

        return null;
    }
}
