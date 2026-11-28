<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\ExcluirContaRequest;
use App\Services\AuditoriaSegurancaDoador;
use App\Services\MensagensDoador;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContaController extends Controller
{
    public function destroy(ExcluirContaRequest $request): JsonResponse
    {
        $doador = $request->user('doador');
        $dados = $request->validated();
        MensagensDoador::exigirSenhaAtual($doador, $dados['senha_atual']);

        DB::transaction(function () use ($doador): void {
            $doador->notificacoes()->delete();

            $disco = config('hemoglovida.foto.disco', 'local');
            if ($doador->foto_path !== null) {
                Storage::disk($disco)->delete($doador->foto_path);
            }

            $doador->delete();
        });

        AuditoriaSegurancaDoador::registrar('doador.conta.excluida', 'ok', $doador, $request);
        Auth::guard('doador')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Conta encerrada com sucesso.']);
    }
}
