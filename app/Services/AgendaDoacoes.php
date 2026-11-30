<?php

namespace App\Services;

use App\Models\Gestao\Hemocentro;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AgendaDoacoes
{
    public const FUSO = 'America/Sao_Paulo';

    /** @return array{pattern: array, blocked: array, overrides: array} */
    public function configuracao(Hemocentro $centro): array
    {
        if ($centro->configuracao_agenda !== null) {
            return json_decode($centro->configuracao_agenda, true, flags: JSON_THROW_ON_ERROR);
        }

        $semana = array_fill(0, 7, ['open' => true, 'start' => '07:00', 'end' => '18:00', 'cap' => 60]);
        $semana[0] = ['open' => false, 'start' => '00:00', 'end' => '00:00', 'cap' => 0];
        $semana[6] = ['open' => true, 'start' => '07:00', 'end' => '12:00', 'cap' => 30];

        return ['pattern' => $semana, 'overrides' => [], 'blocked' => []];
    }

    /** @return array<string, array<string, int>> */
    public function ocupacao(string $cnes, CarbonImmutable $inicio, CarbonImmutable $fim, ?int $ignorarProtocolo = null): array
    {
        $reservas = DB::table('agendamento')
            ->where('cnes_hem', $cnes)
            ->where('status_agendamento', '<>', 'cancelado')
            ->when($ignorarProtocolo !== null, fn ($query) => $query->where('protocolo_agendamento', '<>', $ignorarProtocolo))
            ->where('data_hora_agendamento', '>=', $inicio->utc())
            ->where('data_hora_agendamento', '<', $fim->utc())
            ->select('data_hora_agendamento')->selectRaw('COUNT(*) AS total')
            ->groupBy('data_hora_agendamento')->get();

        $ocupacao = [];
        foreach ($reservas as $reserva) {
            $local = CarbonImmutable::parse($reserva->data_hora_agendamento, 'UTC')->setTimezone(self::FUSO);
            $dia = $local->toDateString();
            $hora = $local->format('H:i');
            $ocupacao[$dia][$hora] = ($ocupacao[$dia][$hora] ?? 0) + (int) $reserva->total;
        }

        return $ocupacao;
    }

    /** @return list<string> */
    public function horariosLivres(CarbonImmutable $dia, array $configuracao, array $ocupacao): array
    {
        $data = $dia->toDateString();
        if (in_array($data, $configuracao['blocked'], true)) {
            return [];
        }

        $excecao = collect($configuracao['overrides'])->firstWhere('date', $data);
        $expediente = $excecao ?? $configuracao['pattern'][$dia->dayOfWeek];
        if (! $expediente['open']) {
            return [];
        }

        $livres = [];
        foreach ($expediente['horarios'] ?? $this->faixasSemanais($dia, $expediente) as $faixa) {
            if (! $faixa['active'] || $dia->setTimeFromTimeString($faixa['start'])->isPast()) {
                continue;
            }

            $ocupados = 0;
            foreach ($ocupacao[$data] ?? [] as $hora => $quantidade) {
                if ($hora >= $faixa['start'] && $hora < $faixa['end']) {
                    $ocupados += $quantidade;
                }
            }
            if ($ocupados < $faixa['vagas']) {
                $livres[] = $faixa['start'];
            }
        }

        return $livres;
    }

    /** @return list<array{start: string, end: string, vagas: int, active: bool}> */
    private function faixasSemanais(CarbonImmutable $dia, array $expediente): array
    {
        $inicio = $dia->setTimeFromTimeString($expediente['start']);
        $fim = $dia->setTimeFromTimeString($expediente['end']);
        $quantidade = (int) ceil($inicio->diffInMinutes($fim) / 60);
        $base = intdiv($expediente['cap'], $quantidade);
        $resto = $expediente['cap'] % $quantidade;
        $faixas = [];

        for ($hora = $inicio; $hora < $fim; $hora = $hora->addHour()) {
            $faixas[] = [
                'start' => $hora->format('H:i'),
                'end' => $hora->addHour()->min($fim)->format('H:i'),
                'vagas' => $base + (count($faixas) < $resto ? 1 : 0),
                'active' => true,
            ];
        }

        return $faixas;
    }
}
