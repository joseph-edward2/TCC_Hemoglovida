<?php

namespace App\Http\Resources\Doador;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'doador' => $this->resource['doador'],
            'doacoes' => $this->resource['doacoes'],
            'proximo_agendamento' => $this->resource['proximo_agendamento'],
            'hemocentros_visitados' => $this->resource['hemocentros_visitados'],
            'campanhas_proximas' => $this->resource['campanhas_proximas'],
            'alertas_criticos' => $this->resource['alertas_criticos'],
            'notificacoes_nao_lidas' => $this->resource['notificacoes_nao_lidas'],
        ];
    }
}
