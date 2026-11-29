<?php

namespace Database\Factories;

use App\Models\Hemocentro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hemocentro>
 */
class HemocentroFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cnes' => fake()->unique()->numerify('#######'),
            'nome' => fake()->company(),
            'endereco' => fake()->address(),
            'contato' => fake()->phoneNumber(),
        ];
    }
}
