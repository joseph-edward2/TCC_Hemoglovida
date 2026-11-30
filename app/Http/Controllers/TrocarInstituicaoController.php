<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrocarInstituicaoController extends Controller
{
    public function store(Request $request, string $instituicao): RedirectResponse
    {
        abort_unless(in_array($instituicao, ['hemocentro', 'hospital'], true), 404);

        foreach (['hospital', 'hemocentro', 'funcionario'] as $guard) {
            Auth::guard($guard)->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route("gestao.{$instituicao}.login");
    }
}
