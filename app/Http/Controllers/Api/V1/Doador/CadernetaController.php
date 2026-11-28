<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doador\ListarCadernetaRequest;
use App\Http\Resources\Doador\CadernetaResource;
use App\Models\Agendamento;
use App\Rules\Cpf;
use App\Services\ComprovantePdf;
use App\Services\HistoricoDoacoes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CadernetaController extends Controller
{
    public function index(ListarCadernetaRequest $request): AnonymousResourceCollection
    {
        $filtros = $request->validated();
        $doador = $request->user('doador');

        $consulta = Agendamento::query()
            ->with(['hemocentro', 'evento'])
            ->where('cpf_doador', $doador->cpf_doador);

        if (isset($filtros['status'])) {
            $consulta->where('status', $filtros['status']);
        }
        if (isset($filtros['de'])) {
            $consulta->whereDate('data_hora_agendamento', '>=', $filtros['de']);
        }
        if (isset($filtros['ate'])) {
            $consulta->whereDate('data_hora_agendamento', '<=', $filtros['ate']);
        }
        if (($filtros['apenas_doacoes'] ?? false) === true) {
            $consulta->whereNotNull('data_hora_coleta')
                ->where('status', '!=', config('hemoglovida.status_cancelado'));
        }

        return CadernetaResource::collection(
            $consulta->latest('data_hora_agendamento')->paginate($filtros['per_page'] ?? 10),
        );
    }

    public function resumo(Request $request): JsonResponse
    {
        $doador = $request->user('doador');
        $historico = new HistoricoDoacoes($doador);

        return response()->json(['data' => [
            'nome_doador' => $doador->nome_doador,
            'tem_foto' => $doador->foto_path !== null,
            'tipo_sanguineo' => $doador->tipo_sanguineo,
            'sexo_doador' => match ($doador->sexo_doador) {
                'M' => 'Masculino',
                'F' => 'Feminino',
                'O' => 'Outro',
                default => null,
            },
            'data_nasc_doador' => $doador->data_nasc_doador?->toDateString(),
            'total_doacoes' => $historico->totalColetas(),
            'dias_desde_ultima' => $historico->diasDesdeUltima(),
        ]]);
    }

    public function show(Request $request, int $agendamento): CadernetaResource
    {
        return new CadernetaResource($this->agendamentoDoDoador($request, $agendamento));
    }

    public function comprovante(Request $request, int $agendamento, ComprovantePdf $pdf): Response
    {
        $registro = $this->agendamentoDoDoador($request, $agendamento);
        $doador = $request->user('doador');

        $linhas = [
            'Doador: '.$doador->nome_doador,
            'CPF: '.Cpf::mascarar($doador->cpf_doador),
            'Tipo sanguineo: '.$doador->tipo_sanguineo,
            'Data do agendamento: '.$registro->data_hora_agendamento?->format('d/m/Y H:i'),
            'Data da coleta: '.($registro->data_hora_coleta?->format('d/m/Y H:i') ?? 'nao informada'),
            'Hemocentro: '.$registro->hemocentro?->nome,
            'Local: '.$registro->evento?->local,
            'Status: '.$registro->status,
            'Volume: '.($registro->volume_ml_doacao === null ? 'nao informado' : $registro->volume_ml_doacao.' ml'),
        ];

        return response($pdf->gerar($linhas), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="comprovante-'.$registro->id.'.pdf"')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'no-store');
    }

    private function agendamentoDoDoador(Request $request, int $id): Agendamento
    {
        return Agendamento::query()
            ->with(['hemocentro', 'evento'])
            ->whereKey($id)
            ->where('cpf_doador', $request->user('doador')->cpf_doador)
            ->firstOrFail();
    }
}
