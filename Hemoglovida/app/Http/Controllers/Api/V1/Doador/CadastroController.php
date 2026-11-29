<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\StoreCadastroRequest;
use App\Http\Resources\Doador\PerfilBasicoResource;
use App\Models\Doador;
use App\Services\MensagensDoador;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class CadastroController extends Controller
{
    public function store(StoreCadastroRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $duplicado = Doador::query()
            ->where('cpf_doador', $dados['cpf_doador'])
            ->orWhere('email_doador', $dados['email_doador'])
            ->orWhere('fone_doador', $dados['fone_doador'])
            ->exists();

        if ($duplicado) {
            throw MensagensDoador::erroValidacao('dados', MensagensDoador::CADASTRO_DUPLICADO);
        }

        try {
            $doador = Doador::query()->create([
                'cpf_doador' => $dados['cpf_doador'],
                'nome_doador' => $dados['nome_doador'],
                'email_doador' => $dados['email_doador'],
                'senha_doador' => $dados['senha_doador'],
                'fone_doador' => $dados['fone_doador'],
                'tipo_sanguineo' => $dados['tipo_sanguineo'],
                'sexo_doador' => $dados['sexo_doador'],
                'data_nasc_doador' => $dados['data_nasc_doador'],
                'termos_aceitos_em' => now(),
            ]);
        } catch (QueryException) {
            throw MensagensDoador::erroValidacao('dados', MensagensDoador::CADASTRO_DUPLICADO);
        }

        return (new PerfilBasicoResource($doador))->response()->setStatusCode(201);
    }
}
