<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\AlterarEmailRequest;
use App\Http\Requests\Doador\AlterarSenhaRequest;
use App\Http\Requests\Doador\AlterarTelefoneRequest;
use App\Http\Requests\Doador\UpdatePerfilRequest;
use App\Http\Resources\Doador\ExportarResource;
use App\Http\Resources\Doador\PerfilResource;
use App\Models\Doador;
use App\Services\AuditoriaSegurancaDoador;
use App\Services\AvisoDoadorMail;
use App\Services\MensagensDoador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class PerfilController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return (new PerfilResource($request->user('doador')))->response()->setStatusCode(200);
    }

    public function update(UpdatePerfilRequest $request): JsonResponse
    {
        $doador = $request->user('doador');
        $dados = $request->validated();

        $doador->fill(array_intersect_key($dados, array_flip(['nome_doador', 'endereco_doador'])));

        if (array_key_exists('preferencias', $dados)) {
            $doador->preferencias = array_merge(
                config('hemoglovida.preferencias_padrao', []),
                $doador->preferencias ?? [],
                $dados['preferencias'],
            );
        }

        $doador->save();
        AuditoriaSegurancaDoador::registrar('doador.perfil.atualizado', 'ok', $doador, $request);

        return (new PerfilResource($doador->fresh()))->response()->setStatusCode(200);
    }

    public function alterarEmail(AlterarEmailRequest $request): JsonResponse
    {
        $doador = $request->user('doador');
        $dados = $request->validated();
        MensagensDoador::exigirSenhaAtual($doador, $dados['senha_atual']);

        if (Doador::query()
            ->where('email_doador', $dados['email_doador'])
            ->whereKeyNot($doador->getKey())
            ->exists()) {
            throw MensagensDoador::erroValidacao('email_doador', 'Não foi possível alterar o dado informado.');
        }

        $emailAntigo = $doador->email_doador;
        $doador->update(['email_doador' => $dados['email_doador']]);
        AuditoriaSegurancaDoador::registrar('doador.perfil.email_alterado', 'ok', $doador, $request);

        Mail::to($emailAntigo)->send(new AvisoDoadorMail(
            'Alteração de e-mail cadastrado',
            "O e-mail cadastrado na sua conta Hemoglovida foi alterado para {$dados['email_doador']}.\n\nSe não foi você, entre em contato com o hemocentro.",
        ));

        return (new PerfilResource($doador->fresh()))->response()->setStatusCode(200);
    }

    public function alterarTelefone(AlterarTelefoneRequest $request): JsonResponse
    {
        $doador = $request->user('doador');
        $dados = $request->validated();
        MensagensDoador::exigirSenhaAtual($doador, $dados['senha_atual']);

        if (Doador::query()
            ->where('fone_doador', $dados['fone_doador'])
            ->whereKeyNot($doador->getKey())
            ->exists()) {
            throw MensagensDoador::erroValidacao('fone_doador', 'Não foi possível alterar o dado informado.');
        }

        $doador->update(['fone_doador' => $dados['fone_doador']]);
        AuditoriaSegurancaDoador::registrar('doador.perfil.telefone_alterado', 'ok', $doador, $request);

        return (new PerfilResource($doador->fresh()))->response()->setStatusCode(200);
    }

    public function alterarSenha(AlterarSenhaRequest $request): JsonResponse
    {
        $doador = $request->user('doador');
        $dados = $request->validated();
        MensagensDoador::exigirSenhaAtual($doador, $dados['senha_atual']);

        $doador->update([
            'senha_doador' => $dados['senha_doador'],
            'senha_alterada_em' => now(),
        ]);
        AuditoriaSegurancaDoador::registrar('doador.perfil.senha_alterada', 'ok', $doador, $request);

        Auth::guard('doador')->logoutOtherDevices($dados['senha_doador']);
        $request->session()->put('doador_senha_carimbo', $doador->fresh()->getAuthPassword());

        Mail::to($doador->email_doador)->send(new AvisoDoadorMail(
            'Senha alterada',
            "Sua senha foi alterada em {$doador->senha_alterada_em->format('d/m/Y H:i')}.\n\nSe não foi você, entre em contato com o hemocentro.",
        ));

        return response()->json(['message' => 'Senha alterada com sucesso.']);
    }

    public function exportar(Request $request): JsonResponse
    {
        $doador = $request->user('doador')->load('notificacoes');

        return (new ExportarResource($doador))->response()->setStatusCode(200);
    }
}
