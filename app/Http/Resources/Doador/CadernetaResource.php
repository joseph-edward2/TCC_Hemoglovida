<?php

namespace App\Http\Resources\Doador;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CadernetaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'data_hora_agendamento' => $this->data_hora_agendamento?->toIso8601String(),
            'data_hora_coleta' => $this->data_hora_coleta?->toIso8601String(),
            'status' => $this->status,
            'status_bolsa_doacao' => $this->status_bolsa_doacao,
            'volume_ml_doacao' => $this->volume_ml_doacao,
            'hemocentro' => [
                'cnes' => $this->whenLoaded('hemocentro', fn () => $this->hemocentro?->cnes),
                'nome' => $this->whenLoaded('hemocentro', fn () => $this->hemocentro?->nome),
            ],
            'evento' => [
                'tipo' => $this->whenLoaded('evento', fn () => $this->evento?->tipo),
                'data_hora' => $this->whenLoaded('evento', fn () => $this->evento?->data_hora?->toIso8601String()),
                'local' => $this->whenLoaded('evento', fn () => $this->evento?->local),
            ],
        ];
    }
}
