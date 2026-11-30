<?php

namespace App\Http\Requests\Doador;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarNotificacoesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maximo = config('hemoglovida.notificacoes.per_page_maximo', 20);

        return [
            'lida' => ['sometimes', 'boolean'],
            'tipo' => ['sometimes', 'string', Rule::in(config('hemoglovida.tipos_notificacao', []))],
            'urgencia' => ['sometimes', 'string', Rule::in(config('hemoglovida.urgencias', []))],
            'tipo_sanguineo' => ['sometimes', 'string', Rule::in(config('hemoglovida.tipos_sanguineos', []))],
            'cidade' => ['sometimes', 'string', Rule::requiredIf($this->has('raio_km')), Rule::in(array_keys(config('hemoglovida.cidades', [])))],
            'raio_km' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'per_page' => ['sometimes', 'integer', 'min:1', "max:{$maximo}"],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lida.boolean' => 'O filtro de leitura deve ser verdadeiro ou falso.',
            'tipo.in' => 'Tipo de notificação desconhecido.',
            'urgencia.in' => 'Urgência desconhecida.',
            'tipo_sanguineo.in' => 'Tipo sanguíneo desconhecido.',
            'cidade.required_if' => 'Informe a cidade para usar o filtro de distância.',
            'cidade.in' => 'Cidade desconhecida.',
            'raio_km.integer' => 'Informe o raio em quilômetros.',
            'raio_km.min' => 'O raio mínimo é 1 km.',
            'raio_km.max' => 'O raio máximo é 500 km.',
            'per_page.integer' => 'Informe um número de itens por página.',
            'per_page.min' => 'Informe ao menos 1 item por página.',
            'per_page.max' => 'O máximo é 20 itens por página.',
            'page.integer' => 'Informe um número de página.',
            'page.min' => 'A página deve começar em 1.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('lida')) {
            $valor = filter_var($this->input('lida'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($valor !== null) {
                $this->merge(['lida' => $valor]);
            }
        }
    }
}
