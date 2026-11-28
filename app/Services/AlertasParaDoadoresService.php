<?php

namespace App\Services;

use App\Models\Doador;
use App\Models\Notificacao;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AlertasParaDoadoresService
{
    public function __construct(private NotificacaoService $notificacoes) {}

    public function sincronizar(string $tipoEvento, int $eventoId): int
    {
        return DB::transaction(function () use ($eventoId): int {
            $evento = DB::table('evento')->where('id_evento', $eventoId)->first();

            if ($evento === null || ! Str::startsWith(Str::lower((string) $evento->tipo_evento), 'alerta')) {
                return 0;
            }

            if ($evento->status_evento !== 'publicado') {
                $this->remover($eventoId);

                return 0;
            }

            $tipos = json_decode((string) ($evento->tipos_sanguineos ?: '[]'), true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($tipos) || $tipos === []) {
                $this->remover($eventoId);

                return 0;
            }

            $destinatarios = Doador::query()
                ->whereIn('tipo_sanguineo', $tipos)
                ->get()
                ->filter(fn (Doador $doador): bool => $this->notificacoes->deveNotificarDoador($doador, 'pedido_doacao'))
                ->values();

            Notificacao::query()
                ->where('dados->evento_id', $eventoId)
                ->whereNull('dados->removido_pelo_doador')
                ->whereNotIn('doador_id', $destinatarios->pluck('id')->all())
                ->delete();

            if ($destinatarios->isEmpty()) {
                return 0;
            }

            $existentes = Notificacao::query()
                ->where('dados->evento_id', $eventoId)
                ->get()
                ->keyBy('doador_id');

            $titulo = (string) ($evento->titulo_evento ?? 'Alerta do hemocentro');
            $mensagem = $evento->desc_evento === null || $evento->desc_evento === '' ? null : (string) $evento->desc_evento;
            $cidade = (string) ($evento->cidade ?? '');
            $uf = $this->ufParaCidade($cidade);
            $urgencia = match ($evento->urgencia) {
                'Crítica' => 'critico',
                'Alta' => 'urgente',
                default => 'rotina',
            };
            $dadosBase = [
                'evento_id' => $eventoId,
                'instituicao' => (string) ($evento->local_evento ?? 'Hemocentro'),
                'motivo' => $mensagem ?? $titulo,
                'urgencia' => $urgencia,
                'meta_doadores' => $destinatarios->count(),
                'cidade' => $cidade,
                'uf' => $uf,
                'raio_km' => $evento->raio_km === null ? null : (int) $evento->raio_km,
                'expira_em' => $this->expiraEm($evento->expiracao_evento),
            ];

            foreach ($destinatarios as $doador) {
                $dados = [...$dadosBase, 'tipo_sanguineo' => (string) $doador->tipo_sanguineo, 'doadores_atuais' => 0];
                $existente = $existentes->get($doador->id);

                if ($existente !== null) {
                    $existente->update([
                        'tipo' => 'pedido_doacao',
                        'titulo' => $titulo,
                        'mensagem' => $mensagem,
                        'dados' => [...($existente->dados ?? []), ...$dados],
                    ]);

                    continue;
                }

                $this->notificacoes->criarParaDoador($doador, 'pedido_doacao', $titulo, $mensagem, $dados);
            }

            return $destinatarios->count();
        });
    }

    public function remover(int $eventoId): int
    {
        return Notificacao::query()->where('dados->evento_id', $eventoId)->delete();
    }

    private function ufParaCidade(string $cidade): ?string
    {
        $uf = config("hemoglovida.cidades.$cidade.uf");

        return is_string($uf) ? $uf : null;
    }

    private function expiraEm(?string $expiracaoEvento): ?string
    {
        if ($expiracaoEvento === null || $expiracaoEvento === '') {
            return null;
        }

        return CarbonImmutable::parse($expiracaoEvento, 'America/Sao_Paulo')
            ->endOfDay()
            ->utc()
            ->toIso8601String();
    }
}
