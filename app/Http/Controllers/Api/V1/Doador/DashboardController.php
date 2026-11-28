<?php

namespace App\Http\Controllers\Api\V1\Doador;

use App\Http\Controllers\Controller;
use App\Http\Resources\Doador\DashboardResource;
use App\Models\Agendamento;
use App\Models\Evento;
use App\Models\Notificacao;
use App\Services\HistoricoDoacoes;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $doador = $request->user('doador');
        $historico = new HistoricoDoacoes($doador, CarbonImmutable::now());
        $resumoDoacoes = $historico->resumo();
        $hemocentrosVisitados = $historico->hemocentrosVisitados();

        $proximoAgendamento = Agendamento::query()
            ->with('hemocentro')
            ->where('cpf_doador', $doador->cpf_doador)
            ->where('status', config('hemoglovida.status_agendado'))
            ->where('data_hora_agendamento', '>=', now())
            ->orderBy('data_hora_agendamento')
            ->first();

        $campanhasProximas = Evento::query()
            ->with('hemocentro')
            ->where('data_hora', '>=', now())
            ->orderBy('data_hora')
            ->limit(5)
            ->get()
            ->map(fn (Evento $evento): array => [
                'id' => $evento->id,
                'tipo' => $evento->tipo,
                'data_hora' => $evento->data_hora?->toIso8601String(),
                'local' => $evento->local,
                'hemocentro' => $evento->hemocentro?->nome,
            ])
            ->all();

        $alertasCriticos = Notificacao::query()
            ->where('doador_id', $doador->getKey())
            ->where('tipo', 'alerta_estoque')
            ->where('dados->urgencia', 'critico')
            ->latest()
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Notificacao $notificacao): array => [
                'id' => $notificacao->id,
                'tipo' => $notificacao->tipo,
                'titulo' => $notificacao->titulo,
                'mensagem' => $notificacao->mensagem,
                'dados' => Arr::only(
                    is_array($notificacao->dados) ? $notificacao->dados : [],
                    config('hemoglovida.dados_permitidos.alerta_estoque', [])
                ),
                'criado_em' => $notificacao->created_at?->toIso8601String(),
            ])
            ->all();

        $dados = [
            'doador' => [
                'nome_doador' => $doador->nome_doador,
                'tem_foto' => $doador->foto_path !== null,
                'tipo_sanguineo' => $doador->tipo_sanguineo,
            ],
            'doacoes' => $resumoDoacoes,
            'proximo_agendamento' => $proximoAgendamento === null ? null : [
                'id' => $proximoAgendamento->id,
                'protocolo' => 'DV'.str_pad((string) $proximoAgendamento->id, 4, '0', STR_PAD_LEFT),
                'hemocentro' => $proximoAgendamento->hemocentro?->nome,
                'hemocentro_nome' => $proximoAgendamento->hemocentro?->nome,
                'data_hora_agendamento' => $proximoAgendamento->data_hora_agendamento?->toIso8601String(),
                'status' => $proximoAgendamento->status,
            ],
            'hemocentros_visitados' => $hemocentrosVisitados,
            'campanhas_proximas' => $campanhasProximas,
            'alertas_criticos' => $alertasCriticos,
            'notificacoes_nao_lidas' => Notificacao::query()
                ->visiveis()
                ->where('doador_id', $doador->getKey())
                ->whereNull('lida_em')
                ->count(),
        ];

        return (new DashboardResource($dados))->response();
    }
}
