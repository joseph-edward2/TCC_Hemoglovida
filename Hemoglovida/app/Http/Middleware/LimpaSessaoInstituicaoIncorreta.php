<?php

namespace App\Http\Middleware;

use App\Models\Funcionario;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LimpaSessaoInstituicaoIncorreta
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $instituicao): Response
    {
        abort_unless(in_array($instituicao, ['hemocentro', 'hospital'], true), 404);

        $funcionario = Auth::guard('funcionario')->user();

        $sessaoDaInstituicao = match ($instituicao) {
            'hemocentro' => Auth::guard('hemocentro')->check()
                || ($funcionario instanceof Funcionario && filled($funcionario->cnes_hem)),
            'hospital' => Auth::guard('hospital')->check()
                || ($funcionario instanceof Funcionario && filled($funcionario->cnpj_hosp)),
        };

        if (! $sessaoDaInstituicao) {
            foreach (['hospital', 'hemocentro', 'funcionario'] as $guard) {
                Auth::guard($guard)->logout();
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
