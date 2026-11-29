<?php

namespace App\Services;

use App\Models\Doador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditoriaSegurancaDoador
{
    /**
     * @param  array<string, scalar|null>  $contexto
     */
    public static function registrar(
        string $evento,
        string $resultado = 'ok',
        ?Doador $doador = null,
        ?Request $request = null,
        array $contexto = []
    ): void {
        $dados = [
            'evento' => $evento,
            'resultado' => $resultado,
            'doador_id' => $doador?->getKey(),
            'ip' => $request?->ip(),
        ];

        foreach ($contexto as $chave => $valor) {
            if (! in_array($chave, ['evento', 'resultado', 'doador_id', 'ip'], true)) {
                $dados[$chave] = $valor;
            }
        }

        try {
            Log::channel((string) config('hemoglovida.auditoria.canal', 'seguranca'))
                ->info('doador.seguranca', $dados);
        } catch (\Throwable) {
        }
    }

    public static function registrarIdentificador(string $evento, string $identificador, ?Request $request = null, string $resultado = 'falha'): void
    {
        self::registrar($evento, $resultado, null, $request, [
            'identificador_hash' => mb_substr(hash('sha256', mb_strtolower($identificador)), 0, 16),
        ]);
    }
}
