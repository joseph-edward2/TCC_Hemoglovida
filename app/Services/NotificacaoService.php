<?php

namespace App\Services;

use App\Models\Doador;
use App\Models\Notificacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class NotificacaoService
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function criarParaDoador(
        Doador $doador,
        string $tipo,
        string $titulo,
        ?string $mensagem = null,
        array $dados = [],
    ): Notificacao {
        $this->validarTipo($tipo);

        return Notificacao::query()->create([
            'doador_id' => $doador->getKey(),
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensagem' => $mensagem,
            'dados' => $this->filtrarDados($tipo, $dados),
            'lida_em' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function criarParaCompativeis(
        string $tipo,
        string $titulo,
        ?string $mensagem = null,
        array $dados = [],
        ?string $tipoSanguineo = null,
    ): int {
        $this->validarTipo($tipo);
        $dadosFiltrados = $this->filtrarDados($tipo, $dados);
        $preferencia = config('hemoglovida.preferencias_notificacao.'.$tipo);
        $criadas = 0;

        Doador::query()
            ->when(
                $tipoSanguineo !== null,
                fn (Builder $consulta): Builder => $consulta->where('tipo_sanguineo', $tipoSanguineo),
            )
            ->chunkById(500, function (Collection $doadores) use (
                $tipo,
                $titulo,
                $mensagem,
                $dadosFiltrados,
                $preferencia,
                &$criadas,
            ): void {
                foreach ($doadores as $doador) {
                    if (! $this->deveNotificar($doador, $preferencia)) {
                        continue;
                    }

                    Notificacao::query()->create([
                        'doador_id' => $doador->getKey(),
                        'tipo' => $tipo,
                        'titulo' => $titulo,
                        'mensagem' => $mensagem,
                        'dados' => $dadosFiltrados,
                        'lida_em' => null,
                    ]);

                    $criadas++;
                }
            });

        return $criadas;
    }

    private function validarTipo(string $tipo): void
    {
        if (! in_array($tipo, config('hemoglovida.tipos_notificacao', []), true)) {
            throw new ErroValidacaoDoador('tipo', 'Tipo de notificação desconhecido.');
        }
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function filtrarDados(string $tipo, array $dados): array
    {
        $permitidas = config('hemoglovida.dados_permitidos.'.$tipo, []);

        return Arr::only($dados, $permitidas);
    }

    public function deveNotificarDoador(Doador $doador, string $tipo): bool
    {
        $this->validarTipo($tipo);

        return $this->deveNotificar($doador, config('hemoglovida.preferencias_notificacao.'.$tipo));
    }

    private function deveNotificar(Doador $doador, ?string $preferencia): bool
    {
        if ($preferencia === null) {
            return true;
        }

        $preferencias = is_array($doador->preferencias) ? $doador->preferencias : [];

        return (bool) ($preferencias[$preferencia] ?? config('hemoglovida.preferencias_padrao.'.$preferencia, false));
    }
}
