<?php

namespace App\Console\Commands\Hemoglovida;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

#[Signature('hemoglovida:preflight')]
#[Description('Verifica pré-requisitos de deploy sem alterar o ambiente.')]
class Preflight extends Command
{
    /**
     * @var array<int, string>
     */
    private const TABELAS = [
        'doadores',
        'notificacoes',
        'agendamentos',
        'sessions',
        'cache',
        'password_reset_tokens',
    ];

    public function handle(): int
    {
        $falhas = 0;

        $falhas += $this->verificar(
            'APP_KEY configurada',
            filled((string) config('app.key')),
            'Defina APP_KEY no ambiente.'
        );

        $producao = app()->environment('production');
        $url = (string) config('app.url');
        $falhas += $this->verificar(
            'APP_URL absoluta e HTTPS em produção',
            ! $producao || (str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false),
            'APP_URL deve ser uma URL HTTPS válida em produção.'
        );

        $falhas += $this->verificar(
            'HSTS habilitado em produção',
            ! $producao || config('hemoglovida.seguranca.hsts') === true,
            'Defina HEMOGLOVIDA_HSTS_ENABLED=true após confirmar HTTPS em toda a cadeia.'
        );

        try {
            DB::connection()->getPdo();
            $falhas += $this->verificar('Conexão com o banco', true, '');
        } catch (\Throwable) {
            $falhas += $this->verificar('Conexão com o banco', false, 'Banco inacessível.');
        }

        foreach (self::TABELAS as $tabela) {
            $falhas += $this->verificar("Tabela {$tabela}", Schema::hasTable($tabela), "Tabela {$tabela} ausente.");
        }

        foreach (['framework', 'framework/cache', 'framework/sessions', 'framework/views', 'logs'] as $diretorio) {
            $caminho = storage_path($diretorio);
            $falhas += $this->verificar(
                "Diretório gravável: {$diretorio}",
                is_dir($caminho) && is_writable($caminho),
                "Tornar {$caminho} gravável."
            );
        }

        $falhas += $this->verificar(
            'Assets locais de Inter e Phosphor',
            is_file(public_path('assets/vendor/fonts/inter/Inter-Regular.woff2'))
                && is_file(public_path('assets/vendor/fonts/phosphor/Phosphor-Regular.woff2'))
                && is_file(public_path('assets/vendor/css/phosphor.css')),
            'Executar a vendorização dos assets antes do deploy.'
        );

        $gdOk = extension_loaded('gd')
            && function_exists('imagecreatefromjpeg')
            && function_exists('imagecreatefrompng')
            && function_exists('imagecreatefromwebp')
            && function_exists('imagejpeg')
            && function_exists('imagepng')
            && function_exists('imagewebp');
        $falhas += $this->verificar(
            'Extensão GD disponível para fotos (JPEG/PNG/WebP)',
            $gdOk,
            'Habilite GD com suporte JPEG/PNG/WebP no PHP; sem isso o envio de foto retorna 503.'
        );

        $this->verificarBloqueadorAgendamentos();

        if ($falhas > 0) {
            $this->error("Preflight encontrou {$falhas} problema(s).");

            return self::FAILURE;
        }

        $this->info('Preflight concluído sem falhas.');

        return self::SUCCESS;
    }

    private function verificar(string $rotulo, bool $ok, string $orientacao): int
    {
        if ($ok) {
            $this->line("OK: {$rotulo}");

            return 0;
        }

        $this->error("FALHA: {$rotulo}. {$orientacao}");

        return 1;
    }

    private function verificarBloqueadorAgendamentos(): void
    {
        foreach (Route::getRoutes() as $rota) {
            if (! in_array('POST', $rota->methods(), true) || ! str_contains($rota->uri(), 'agendamentos')) {
                continue;
            }

            $middleware = array_map('strval', $rota->gatherMiddleware());
            $autenticado = false;
            foreach ($middleware as $item) {
                if (str_starts_with($item, 'auth')) {
                    $autenticado = true;
                    break;
                }
            }

            if (! $autenticado) {
                $this->warn('BLOQUEADOR EXTERNO: a rota POST '.$rota->uri().' não exige autenticação; corrija fora da zona congelada antes de liberar o deploy.');
            } else {
                $this->line('OK: BLOQUEADOR EXTERNO — a rota POST '.$rota->uri().' exige autenticação.');
            }

            return;
        }

        $this->warn('BLOQUEADOR EXTERNO: rota POST de agendamentos não encontrada; conferir zona congelada.');
    }
}
