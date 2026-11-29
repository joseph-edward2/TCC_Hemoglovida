<?php

namespace App\Http\Requests\Doador;

use App\Rules\NomeCompleto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePerfilRequest extends FormRequest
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
            'nome_doador' => ['sometimes', 'required', new NomeCompleto],
            'endereco_doador' => ['sometimes', 'nullable', 'string', 'max:255'],
            'preferencias' => ['sometimes', 'array'],
            'preferencias.*' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'endereco_doador.max' => 'O endereço deve ter no máximo 255 caracteres.',
            'preferencias.array' => 'As preferências devem ser um objeto.',
            'preferencias.*.boolean' => 'Cada preferência deve ser verdadeira ou falsa.',
        ];
    }

    protected function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $preferencias = $this->input('preferencias');
            if (! is_array($preferencias)) {
                return;
            }

            $permitidas = array_keys(config('hemoglovida.preferencias_padrao', []));
            foreach (array_keys($preferencias) as $chave) {
                if (! in_array($chave, $permitidas, true)) {
                    $validator->errors()->add('preferencias', 'Preferência desconhecida.');
                }
            }
        });
    }
}
