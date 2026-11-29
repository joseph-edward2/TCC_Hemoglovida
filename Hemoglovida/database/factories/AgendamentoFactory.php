<?php

namespace Database\Factories;

use App\Models\Agendamento;
use App\Models\Evento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agendamento>
 */
class AgendamentoFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(function (Agendamento $agendamento): void {
            if ($agendamento->hemocentro_id === null) {
                $agendamento->hemocentro_id = $agendamento->evento->hemocentro_id;
            }
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cpf_doador' => fake()->numerify('###########'),
            'evento_id' => Evento::factory(),
            'hemocentro_id' => null,
            'data_hora_agendamento' => fake()->dateTimeBetween('+1 day', '+1 month'),
            'status' => 'agendado',
        ];
    }
}
