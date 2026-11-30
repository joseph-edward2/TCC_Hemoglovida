<?php

namespace App\Http\Requests\Doador;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarCadernetaRequest extends FormRequest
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
        return [
            'status' => ['sometimes', 'string', Rule::in(['agendado', 'realizado', 'cancelado'])],
            'de' => ['sometimes', 'date_format:Y-m-d'],
            'ate' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:de'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'apenas_doacoes' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Status desconhecido.',
            'de.date_format' => 'Informe a data inicial no formato AAAA-MM-DD.',
            'ate.date_format' => 'Informe a data final no formato AAAA-MM-DD.',
            'ate.after_or_equal' => 'A data final não pode ser anterior à inicial.',
            'per_page.max' => 'O máximo é 20 itens por página.',
            'apenas_doacoes.boolean' => 'O filtro de doações deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('apenas_doacoes')) {
            $valor = filter_var($this->input('apenas_doacoes'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($valor !== null) {
                $this->merge(['apenas_doacoes' => $valor]);
            }
        }
    }
}
