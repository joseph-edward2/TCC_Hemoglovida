<?php

namespace App\Http\Resources\Doador;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerfilResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sexos = ['M' => 'Masculino', 'F' => 'Feminino', 'O' => 'Outro'];

        return [
            'nome_doador' => $this->nome_doador,
            'email_doador' => $this->email_doador,
            'fone_doador' => $this->fone_doador,
            'cpf_doador' => $this->cpfMascarado,
            'tipo_sanguineo' => $this->tipo_sanguineo,
            'sexo_doador' => $sexos[$this->sexo_doador] ?? $this->sexo_doador,
            'data_nasc_doador' => $this->data_nasc_doador?->toDateString(),
            'endereco_doador' => $this->endereco_doador,
            'preferencias' => $this->preferencias,
            'tem_foto' => $this->foto_path !== null,
            'dias_desde_ultima_alteracao_senha' => $this->senha_alterada_em === null
                ? null
                : (int) $this->senha_alterada_em->diffInDays(),
        ];
    }
}
