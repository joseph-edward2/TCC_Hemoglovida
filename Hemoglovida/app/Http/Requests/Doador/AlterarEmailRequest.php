<?php

namespace App\Http\Requests\Doador;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AlterarEmailRequest extends FormRequest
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
            'email_doador' => ['required', 'email', 'max:150'],
            'senha_atual' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email_doador.required' => 'Informe o novo e-mail.',
            'email_doador.email' => 'Informe um e-mail válido.',
            'senha_atual.required' => 'Informe sua senha atual.',
        ];
    }
}
