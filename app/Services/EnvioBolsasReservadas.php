<?php

namespace App\Services;

use App\Enums\StatusBolsa;
use App\Enums\TipoSanguineo;
use App\Models\BolsaSangue;
use App\Models\Pedido;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EnvioBolsasReservadas
{
    public function enviar(Pedido $pedido): void
    {
        $lotes = $pedido->lotesReservados()->orderBy('bolsa_sangue.isbt')->lockForUpdate()->get();
        if ($lotes->isEmpty()) {
            throw ValidationException::withMessages(['pedido' => 'Separe as bolsas antes de enviar o pedido.']);
        }
        if ($lotes->sum('pivot.quantidade') > $pedido->quant_ped) {
            throw ValidationException::withMessages(['pedido' => 'A reserva excede a quantidade solicitada.']);
        }

        $tipoPedido = TipoSanguineo::tryFrom(strtoupper(trim((string) $pedido->getRawOriginal('tipo_sanguineo_ped'))));
        foreach ($lotes as $lote) {
            $tipoLote = TipoSanguineo::tryFrom(strtoupper(trim((string) $lote->getRawOriginal('tipo_bolsa'))));
            if ($lote->cnes_hem !== $pedido->cnes_hem || $tipoLote === null || $tipoLote !== $tipoPedido || $lote->vencida) {
                throw ValidationException::withMessages(['pedido' => 'Confira a origem, o tipo e a validade das bolsas reservadas.']);
            }

            $reaproveitarLote = $lote->quant_bolsa === 0 && $lote->id_ped === null
                && in_array($lote->cnpj_hosp, [null, $pedido->cnpj_hosp], true)
                && $lote->data_hora_recebimento_bolsa === null && $lote->paciente_destino_bolsa === null
                && in_array($lote->getRawOriginal('disponibilidade_bolsa'), [StatusBolsa::Reservado->value, StatusBolsa::Reservada->value], true);

            for ($unidade = 0; $unidade < $lote->pivot->quantidade; $unidade++) {
                if ($unidade === 0 && $reaproveitarLote) {
                    $bolsa = $lote;
                } else {
                    $bolsa = $lote->replicate();
                    $bolsa->isbt = $this->novoIsbt();
                }

                $bolsa->quant_bolsa = 1;
                $bolsa->tipo_bolsa = $tipoLote;
                $bolsa->cnpj_hosp = $pedido->cnpj_hosp;
                $bolsa->id_ped = $pedido->id_ped;
                $bolsa->disponibilidade_bolsa = StatusBolsa::EmTransito;
                $bolsa->data_hora_envio_bolsa = $pedido->data_hora_envio_ped ?? now();
                $bolsa->data_hora_recebimento_bolsa = null;
                $bolsa->data_hora_saida_bolsa = null;
                $bolsa->paciente_destino_bolsa = null;
                $bolsa->save();
            }
        }
    }

    private function novoIsbt(): string
    {
        do {
            $isbt = 'TMP-'.Str::upper(Str::random(16));
        } while (BolsaSangue::query()->whereKey($isbt)->exists());

        return $isbt;
    }
}
