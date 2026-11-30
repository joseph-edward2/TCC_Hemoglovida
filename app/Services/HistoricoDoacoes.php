<?php

namespace App\Services;

use App\Models\Agendamento;
use App\Models\Doador;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class HistoricoDoacoes
{
    private readonly CarbonImmutable $agora;

    private ?Collection $coletas = null;

    public function __construct(
        private readonly Doador $doador,
        ?CarbonImmutable $agora = null,
    ) {
        $this->agora = $agora ?? CarbonImmutable::now();
    }

    public function coletas(): Collection
    {
        return $this->coletas ??= Agendamento::query()
            ->with('hemocentro')
            ->where('cpf_doador', $this->doador->cpf_doador)
            ->whereNotNull('data_hora_coleta')
            ->where('status', '!=', config('hemoglovida.status_cancelado'))
            ->get();
    }

    public function totalColetas(): int
    {
        return $this->coletas()->count();
    }

    public function ultimaColeta(): ?Agendamento
    {
        return $this->coletas()->sortByDesc('data_hora_coleta')->first();
    }

    public function diasDesdeUltima(): ?int
    {
        $ultimaDoacao = $this->ultimaColeta()?->data_hora_coleta;

        return $ultimaDoacao === null
            ? null
            : $ultimaDoacao->startOfDay()->diffInDays($this->agora->startOfDay());
    }

    /**
     * @return array{total: int, vidas_impactadas: int, hemocentros_visitados: int, ultima_doacao_em: ?string, dias_desde_ultima: ?int, pode_doar: bool, proxima_data_elegivel: ?string}
     */
    public function resumo(): array
    {
        $coletas = $this->coletas();
        $total = $coletas->count();
        $ultimaDoacao = $this->ultimaColeta()?->data_hora_coleta;
        $intervalo = (int) config('hemoglovida.intervalo_doacao_dias.'.$this->doador->sexo_doador, 90);
        $dataElegivel = $ultimaDoacao?->startOfDay()->addDays($intervalo);

        return [
            'total' => $total,
            'vidas_impactadas' => $total * (int) config('hemoglovida.vidas_por_doacao', 4),
            'hemocentros_visitados' => $coletas->pluck('hemocentro_id')->unique()->count(),
            'ultima_doacao_em' => $ultimaDoacao?->toIso8601String(),
            'dias_desde_ultima' => $this->diasDesdeUltima(),
            'pode_doar' => $dataElegivel === null || $this->agora->startOfDay()->greaterThanOrEqualTo($dataElegivel),
            'proxima_data_elegivel' => $dataElegivel?->toDateString(),
        ];
    }

    /**
     * @return array<int, array{id: int, nome: ?string, ultima_visita_em: ?string}>
     */
    public function hemocentrosVisitados(int $limite = 5): array
    {
        return $this->coletas()
            ->groupBy('hemocentro_id')
            ->map(function ($grupo): array {
                $ultimaVisita = $grupo->sortByDesc('data_hora_coleta')->first();

                return [
                    'id' => (int) $ultimaVisita->hemocentro_id,
                    'nome' => $ultimaVisita->hemocentro?->nome,
                    'ultima_visita_em' => $ultimaVisita->data_hora_coleta?->toIso8601String(),
                ];
            })
            ->sortByDesc('ultima_visita_em')
            ->values()
            ->take($limite)
            ->all();
    }
}
