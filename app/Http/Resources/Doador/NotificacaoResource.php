<?php

namespace App\Http\Resources\Doador;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class NotificacaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $dados = is_array($this->dados) ? $this->dados : [];
        $permitidas = config('hemoglovida.dados_permitidos.'.$this->tipo, []);

        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            'mensagem' => $this->mensagem,
            'dados' => Arr::only($dados, $permitidas),
            'lida' => $this->lida_em !== null,
            'lida_em' => $this->lida_em?->toIso8601String(),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
