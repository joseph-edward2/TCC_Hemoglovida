<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgendamentoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $gestao = $this->route('agendamento')->atendimento()->exists();

        return [
            'id_evento' => ['required_with:cnes_hem', 'integer', $gestao ? Rule::exists('evento', 'id_evento') : Rule::exists('eventos', 'id')],
            'cnes_hem' => ['required_with:id_evento', 'string', 'size:7', $gestao ? Rule::exists('hemocentro', 'cnes_hem') : Rule::exists('hemocentros', 'cnes')],
            'data_hora_agendamento' => $gestao ? ['sometimes', 'string', 'date'] : ['sometimes', 'date', 'after:now'],
        ];
    }
}
