<?php

namespace Database\Factories\Gestao;

use App\Models\Gestao\Doador;
use App\Models\Gestao\Evento;
use App\Models\Gestao\Notificacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notificacao>
 */
class NotificacaoFactory extends Factory
{
    protected $model = Notificacao::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cpf_doador' => Doador::factory(),
            'id_evento' => Evento::factory(),
            'protocolo_agendamento' => null,
            'tipo_notificacao' => 'agendamento_confirmado',
            'dist_notificacao' => 'email',
            'criada_em' => now(),
        ];
    }
}
