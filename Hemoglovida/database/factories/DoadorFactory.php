<?php

namespace Database\Factories;

use App\Models\Doador;
use App\Rules\Cpf;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doador>
 */
class DoadorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cpf_doador' => Cpf::gerarValido(),
            'nome_doador' => fake()->name(),
            'email_doador' => fake()->unique()->safeEmail(),
            'senha_doador' => 'Senha@123',
            'fone_doador' => sprintf('%02d9%08d', fake()->numberBetween(11, 99), fake()->randomNumber(8, true)),
            'tipo_sanguineo' => fake()->randomElement(config('hemoglovida.tipos_sanguineos')),
            'sexo_doador' => fake()->randomElement(['M', 'F', 'O']),
            'data_nasc_doador' => fake()->dateTimeBetween('-60 years', '-20 years')->format('Y-m-d'),
            'endereco_doador' => null,
            'foto_path' => null,
            'preferencias' => config('hemoglovida.preferencias_padrao'),
            'senha_alterada_em' => null,
            'termos_aceitos_em' => now(),
        ];
    }
}
