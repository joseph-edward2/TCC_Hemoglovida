<?php

namespace App\Http\Requests\Doador;

use App\Services\MensagensDoador;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RedefinirSenhaRequest extends FormRequest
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
            'email_doador' => ['required', 'string', 'email:rfc', 'max:150'],
            'token' => ['required', 'string'],
            'senha_doador' => ['required', 'string', MensagensDoador::regraSenha(), 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email_doador.required' => 'Informe seu e-mail.',
            'token.required' => 'O token de redefinição é obrigatório.',
            'senha_doador.confirmed' => 'A confirmação da senha não corresponde.',
        ];
    }
}
