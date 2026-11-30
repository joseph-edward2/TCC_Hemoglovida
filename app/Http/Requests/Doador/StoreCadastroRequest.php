<?php

namespace App\Http\Requests\Doador;

use App\Rules\Cpf;
use App\Rules\NomeCompleto;
use App\Rules\TelefoneBr;
use App\Services\MensagensDoador;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCadastroRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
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
            'nome_doador' => ['required', 'string', new NomeCompleto],
            'email_doador' => ['required', 'string', 'email:rfc', 'max:150'],
            'cpf_doador' => ['required', 'string', new Cpf],
            'data_nasc_doador' => [
                'required',
                'string',
                'date_format:Y-m-d',
                'before_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }
                    $data = Carbon::createFromFormat('!Y-m-d', $value);
                    if ($data === false || $data->format('Y-m-d') !== $value) {
                        return;
                    }
                    $idade = $data->age;
                    if ($idade < config('hemoglovida.idade_minima') || $idade > config('hemoglovida.idade_maxima')) {
                        $fail('A idade deve estar entre '.config('hemoglovida.idade_minima').' e '.config('hemoglovida.idade_maxima').' anos.');
                    }
                },
            ],
            'tipo_sanguineo' => ['required', 'string', 'in:'.implode(',', config('hemoglovida.tipos_sanguineos'))],
            'senha_doador' => ['required', 'string', MensagensDoador::regraSenha(), 'confirmed'],
            'fone_doador' => ['required', 'string', new TelefoneBr],
            'sexo_doador' => ['required', 'string', 'in:'.implode(',', config('hemoglovida.sexos'))],
            'aceite_termos' => ['required', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'nome_doador.string' => 'Informe um nome completo válido.',
            'email_doador.email' => 'Informe um e-mail válido.',
            'email_doador.max' => 'O e-mail deve ter no máximo 150 caracteres.',
            'data_nasc_doador.date_format' => 'A data de nascimento deve estar no formato aaaa-mm-dd.',
            'data_nasc_doador.before_or_equal' => 'A data de nascimento não pode ser futura.',
            'tipo_sanguineo.in' => 'Selecione um tipo sanguíneo válido.',
            'senha_doador.confirmed' => 'A confirmação da senha não corresponde.',
            'sexo_doador.in' => 'Selecione um gênero válido.',
            'aceite_termos.accepted' => 'Você precisa aceitar os termos de uso.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nome_doador' => 'nome completo',
            'email_doador' => 'e-mail',
            'cpf_doador' => 'CPF',
            'data_nasc_doador' => 'data de nascimento',
            'tipo_sanguineo' => 'tipo sanguíneo',
            'senha_doador' => 'senha',
            'fone_doador' => 'telefone',
            'sexo_doador' => 'gênero',
            'aceite_termos' => 'aceite dos termos',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf_doador' => Cpf::normalizar($this->input('cpf_doador', '')),
            'fone_doador' => TelefoneBr::normalizar($this->input('fone_doador', '')),
        ]);
    }
}
