<?php

namespace App\Http\Resources\Doador;

use App\Rules\Cpf;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerfilBasicoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'nome_doador' => $this->nome_doador,
            'email_doador' => $this->email_doador,
            'fone_doador' => $this->fone_doador,
            'cpf_doador' => Cpf::mascarar($this->cpf_doador),
            'tipo_sanguineo' => $this->tipo_sanguineo,
        ];
    }
}
