<?php

namespace App\Http\Resources\Doador;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExportarResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'cpf_doador' => $this->cpf_doador,
            'nome_doador' => $this->nome_doador,
            'email_doador' => $this->email_doador,
            'fone_doador' => $this->fone_doador,
            'tipo_sanguineo' => $this->tipo_sanguineo,
            'sexo_doador' => $this->sexo_doador,
            'data_nasc_doador' => $this->data_nasc_doador?->toDateString(),
            'endereco_doador' => $this->endereco_doador,
            'preferencias' => $this->preferencias,
            'senha_alterada_em' => $this->senha_alterada_em?->toIso8601String(),
            'termos_aceitos_em' => $this->termos_aceitos_em?->toIso8601String(),
            'criado_em' => $this->created_at?->toIso8601String(),
            'atualizado_em' => $this->updated_at?->toIso8601String(),
            'notificacoes' => $this->whenLoaded('notificacoes', fn () => $this->notificacoes->map(fn ($notificacao): array => [
                'tipo' => $notificacao->tipo,
                'titulo' => $notificacao->titulo,
                'mensagem' => $notificacao->mensagem,
                'dados' => $notificacao->dados,
                'lida_em' => $notificacao->lida_em?->toIso8601String(),
                'criado_em' => $notificacao->created_at?->toIso8601String(),
            ])->all()),
        ];
    }
}
