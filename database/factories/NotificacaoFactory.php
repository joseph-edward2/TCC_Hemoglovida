<?php

namespace Database\Factories;

use App\Models\Doador;
use App\Models\Notificacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notificacao>
 */
class NotificacaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'doador_id' => Doador::factory(),
            'tipo' => 'sistema',
            'titulo' => fake()->sentence(3),
            'mensagem' => fake()->sentence(),
            'dados' => null,
            'lida_em' => null,
        ];
    }

    public function pedidoDoacao(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => 'pedido_doacao',
            'titulo' => 'Pedido de doação',
            'dados' => [
                'tipo_sanguineo' => fake()->randomElement(config('hemoglovida.tipos_sanguineos')),
                'instituicao' => 'Hemocentro Central',
                'motivo' => 'Paciente em tratamento',
                'urgencia' => 'urgente',
                'meta_doadores' => 15,
                'doadores_atuais' => 8,
                'cidade' => 'São Paulo',
                'uf' => 'SP',
            ],
        ]);
    }

    public function critica(): static
    {
        return $this->state(fn (array $attributes): array => [
            'dados' => array_merge($attributes['dados'] ?? [], ['urgencia' => 'critico']),
        ]);
    }
}
