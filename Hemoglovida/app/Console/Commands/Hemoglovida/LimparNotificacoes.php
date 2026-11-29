<?php

namespace App\Console\Commands\Hemoglovida;

use App\Models\Notificacao;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hemoglovida:limpar-notificacoes {--dias= : Dias de retenção das notificações}')]
#[Description('Remove notificações antigas do módulo do doador.')]
class LimparNotificacoes extends Command
{
    public function handle(): int
    {
        $dias = (int) ($this->option('dias') ?: config('hemoglovida.retencao.notificacoes_dias', 90));

        if ($dias < 1) {
            $this->error('A retenção deve ser de pelo menos 1 dia.');

            return self::FAILURE;
        }

        $removidas = Notificacao::query()
            ->where('created_at', '<', now()->subDays($dias))
            ->delete();

        $this->info("{$removidas} notificacao(oes) removida(s).");

        return self::SUCCESS;
    }
}
