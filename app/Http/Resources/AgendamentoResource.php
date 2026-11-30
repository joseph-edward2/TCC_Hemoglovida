<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgendamentoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_evento' => $this->atendimento?->id_evento ?? $this->evento_id,
            'cnes_hem' => $this->whenLoaded('hemocentro', fn () => $this->hemocentro->cnes),
            'data_hora_agendamento' => $this->data_hora_agendamento?->toISOString(),
            'data_hora_coleta' => $this->data_hora_coleta?->toISOString(),
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
