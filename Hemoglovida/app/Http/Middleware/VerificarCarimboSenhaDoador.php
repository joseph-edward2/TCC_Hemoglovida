<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarCarimboSenhaDoador
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('doador');
        $doador = $guard->user();

        if ($doador === null) {
            return $next($request);
        }

        $carimbo = $request->session()->get('doador_senha_carimbo');
        $hashAtual = $doador->getAuthPassword();

        if (! is_string($carimbo) || ! is_string($hashAtual) || ! hash_equals($hashAtual, $carimbo)) {
            $guard->logout();
            $request->session()->forget('doador_senha_carimbo');
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('api/*')) {
                throw new AuthenticationException('Unauthenticated.', ['doador']);
            }

            return redirect('/usuario/login.html');
        }

        return $next($request);
    }
}
