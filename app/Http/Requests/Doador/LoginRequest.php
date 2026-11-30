<?php

namespace App\Http\Requests\Doador;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
            'identificador' => ['required', 'string'],
            'senha_doador' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identificador.required' => 'Informe seu CPF ou telefone.',
            'senha_doador.required' => 'Informe sua senha.',
        ];
    }
}
