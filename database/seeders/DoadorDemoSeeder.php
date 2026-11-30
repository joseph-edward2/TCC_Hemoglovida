<?php

namespace Database\Seeders;

use App\Models\Doador;
use App\Models\Notificacao;
use App\Rules\Cpf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DoadorDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('O seeder demonstrativo nao pode ser executado em producao.');
        }

        $senha = Str::password(16);

        $doador = Doador::query()->firstOrCreate(
            ['email_doador' => 'doador.demo@hemoglovida.test'],
            [
                'cpf_doador' => Cpf::gerarValido(),
                'nome_doador' => 'Doador Demonstrativo',
                'senha_doador' => $senha,
                'fone_doador' => '21999990000',
                'tipo_sanguineo' => 'O+',
                'sexo_doador' => 'O',
                'data_nasc_doador' => '1990-05-10',
                'endereco_doador' => 'Rua de Demonstração, 123',
                'termos_aceitos_em' => now(),
            ],
        );

        $doador->forceFill(['senha_doador' => $senha])->save();

        $this->command?->info('Senha do doador demonstrativo desta execução: '.$senha);

        $notificacoes = [
            [
                'titulo' => 'Pedido crítico de O+ no Hospital Municipal',
                'tipo' => 'pedido_doacao',
                'mensagem' => 'Hospital Municipal precisa de doadores de O+ com urgência crítica.',
                'dados' => [
                    'tipo_sanguineo' => 'O+',
                    'instituicao' => 'Hospital Municipal',
                    'motivo' => 'Paciente em cirurgia',
                    'urgencia' => 'critico',
                    'meta_doadores' => 15,
                    'doadores_atuais' => 3,
                    'cidade' => 'Rio de Janeiro',
                    'uf' => 'RJ',
                ],
            ],
            [
                'titulo' => 'Pedido urgente de O+ na Santa Casa',
                'tipo' => 'pedido_doacao',
                'mensagem' => 'Santa Casa precisa de doadores de O+ nesta semana.',
                'dados' => [
                    'tipo_sanguineo' => 'O+',
                    'instituicao' => 'Santa Casa',
                    'motivo' => 'Tratamento oncológico',
                    'urgencia' => 'urgente',
                    'meta_doadores' => 20,
                    'doadores_atuais' => 8,
                    'cidade' => 'Rio de Janeiro',
                    'uf' => 'RJ',
                ],
            ],
            [
                'titulo' => 'Pedido de rotina de O+ no Hemocentro Regional',
                'tipo' => 'pedido_doacao',
                'mensagem' => 'Hemocentro Regional abre campanha de reposição de estoque.',
                'dados' => [
                    'tipo_sanguineo' => 'O+',
                    'instituicao' => 'Hemocentro Regional',
                    'motivo' => 'Reposição programada',
                    'urgencia' => 'rotina',
                    'meta_doadores' => 30,
                    'doadores_atuais' => 12,
                    'cidade' => 'Rio de Janeiro',
                    'uf' => 'RJ',
                ],
            ],
            [
                'titulo' => 'Estoque crítico de O+',
                'tipo' => 'alerta_estoque',
                'mensagem' => 'O hemocentro regional está com estoque crítico de sangue O+.',
                'dados' => ['tipo_sanguineo' => 'O+', 'urgencia' => 'critico', 'instituicao' => 'Hemocentro Regional'],
            ],
            [
                'titulo' => 'Estoque baixo de O-',
                'tipo' => 'alerta_estoque',
                'mensagem' => 'O hemocentro regional está com estoque baixo de sangue O-.',
                'dados' => ['tipo_sanguineo' => 'O-', 'urgencia' => 'urgente', 'instituicao' => 'Hemocentro Regional'],
            ],
        ];

        foreach ($notificacoes as $notificacao) {
            Notificacao::query()->firstOrCreate(
                ['doador_id' => $doador->getKey(), 'titulo' => $notificacao['titulo']],
                $notificacao,
            );
        }
    }
}
