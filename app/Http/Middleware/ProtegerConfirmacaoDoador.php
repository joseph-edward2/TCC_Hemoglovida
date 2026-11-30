<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtegerConfirmacaoDoador
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('hemoglovida.proteger_paginas')) {
            return $next($request);
        }

        $desafio = $request->session()->get('doador_login_desafio');
        $valido = is_array($desafio)
            && isset($desafio['doador_id'], $desafio['hash'], $desafio['expira_em'])
            && is_numeric($desafio['expira_em'])
            && now()->timestamp < (int) $desafio['expira_em'];

        if (! $valido) {
            return redirect()->guest(route('usuario.login'));
        }

        return $next($request);
    }
}
