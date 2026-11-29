<?php

namespace App\Http\Requests\Doador;

use App\Rules\TelefoneBr;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AlterarTelefoneRequest extends FormRequest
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
            'fone_doador' => ['required', new TelefoneBr],
            'senha_atual' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fone_doador.required' => 'Informe o novo telefone.',
            'senha_atual.required' => 'Informe sua senha atual.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('fone_doador')) {
            $this->merge(['fone_doador' => (new TelefoneBr)->normalizar($this->input('fone_doador'))]);
        }
    }
}
