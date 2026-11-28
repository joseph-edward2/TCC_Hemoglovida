<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\EsqueciSenhaRequest;
use App\Http\Requests\Doador\RedefinirSenhaRequest;
use App\Models\Doador;
use App\Services\AuditoriaSegurancaDoador;
use App\Services\AvisoDoadorMail;
use App\Services\MensagensDoador;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SenhaController extends Controller
{
    public function esqueci(EsqueciSenhaRequest $request): JsonResponse
    {
        $dados = $request->validated();
        Password::broker('doadores')->sendResetLink(['email_doador' => $dados['email_doador']]);
        AuditoriaSegurancaDoador::registrarIdentificador(
            'doador.senha.recuperacao_solicitada',
            $dados['email_doador'],
            $request,
            'ok',
        );

        return response()->json(['message' => MensagensDoador::RECUPERACAO_SENHA]);
    }

    public function redefinir(RedefinirSenhaRequest $request): JsonResponse
    {
        $dados = $request->validated();
        $doadorAlterado = null;

        $status = Password::broker('doadores')->reset([
            'email_doador' => $dados['email_doador'],
            'token' => $dados['token'],
            'password' => $dados['senha_doador'],
        ], function (Doador $doador, string $senha) use ($request, &$doadorAlterado): void {
            $doador->forceFill([
                'senha_doador' => $senha,
                'senha_alterada_em' => now(),
            ])->save();

            $doadorAlterado = $doador;

            Mail::to($doador->email_doador)->send(new AvisoDoadorMail(
                'Sua senha foi alterada — Hemoglovida',
                'Sua senha foi alterada com sucesso. Se você não fez essa alteração, entre em contato com o Hemoglovida.'
            ));

            if (Auth::guard('doador')->id() === $doador->id) {
                $request->session()->put('doador_senha_carimbo', $doador->getAuthPassword());
            }
        });

        if ($status !== Password::PASSWORD_RESET) {
            AuditoriaSegurancaDoador::registrarIdentificador(
                'doador.senha.redefinicao_falha',
                $dados['email_doador'],
                $request,
            );

            throw MensagensDoador::erroValidacao('token', 'Não foi possível redefinir a senha. Solicite um novo link.');
        }

        AuditoriaSegurancaDoador::registrar('doador.senha.redefinida', 'ok', $doadorAlterado, $request);

        return response()->json(['message' => MensagensDoador::SENHA_REDEFINIDA]);
    }
}
