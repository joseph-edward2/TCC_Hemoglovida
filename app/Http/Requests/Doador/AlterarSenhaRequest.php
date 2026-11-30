<?php

namespace App\Http\Requests\Doador;

use App\Services\MensagensDoador;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class AlterarSenhaRequest extends FormRequest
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
            'senha_atual' => ['required', 'string'],
            'senha_doador' => [
                'required',
                'confirmed',
                MensagensDoador::regraSenha(),
                function (string $attribute, mixed $value, $fail): void {
                    if (Hash::check($value, $this->user('doador')->getAuthPassword())) {
                        $fail('A nova senha deve ser diferente da senha atual.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'senha_atual.required' => 'Informe sua senha atual.',
            'senha_doador.required' => 'Informe a nova senha.',
            'senha_doador.confirmed' => 'A confirmação da nova senha não confere.',
        ];
    }
}
