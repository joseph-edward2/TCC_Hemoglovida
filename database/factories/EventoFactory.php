<?php

namespace Database\Factories;

use App\Models\Evento;
use App\Models\Hemocentro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evento>
 */
class EventoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hemocentro_id' => Hemocentro::factory(),
            'tipo' => 'Coleta de sangue',
            'data_hora' => fake()->dateTimeBetween('+1 day', '+1 month'),
            'local' => fake()->address(),
            'descricao' => fake()->sentence(),
        ];
    }
}
