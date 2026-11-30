<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ProtegerPaginaDoador
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('hemoglovida.proteger_paginas')) {
            return $next($request);
        }

        $guard = Auth::guard('doador');

        if (! $guard->check()) {
            return redirect()->guest(route('usuario.login'));
        }

        $doador = $guard->user();
        $carimbo = $request->session()->get('doador_senha_carimbo');

        if ($carimbo !== $doador->getAuthPassword()) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(route('usuario.login'));
        }

        return $next($request);
    }
}
