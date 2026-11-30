<?php

namespace App\Services;

use App\Models\Doador;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class QrAcessoDoador
{
    /**
     * @return array{token: string, expira_em: string, validade_segundos: int}
     */
    public function gerar(Doador $doador): array
    {
        $validade = (int) config('hemoglovida.qr.ttl_segundos', 300);
        $token = Str::random(40);
        $chave = $this->chaveToken($token);
        $chaveAnterior = Cache::get($this->chaveAtual($doador));

        if (is_string($chaveAnterior) && $chaveAnterior !== $chave) {
            Cache::forget($chaveAnterior);
        }

        Cache::put($chave, $doador->getKey(), $validade);
        Cache::put($this->chaveAtual($doador), $chave, $validade);

        return [
            'token' => $token,
            'expira_em' => CarbonImmutable::now()->addSeconds($validade)->toIso8601String(),
            'validade_segundos' => $validade,
        ];
    }

    public function validar(string $token): ?Doador
    {
        $doadorId = Cache::get($this->chaveToken($token));

        if (! is_int($doadorId) && ! is_numeric($doadorId)) {
            return null;
        }

        return Doador::query()->whereKey((int) $doadorId)->first();
    }

    private function chaveToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function chaveAtual(Doador $doador): string
    {
        return 'qr_token_atual_doador:'.$doador->getKey();
    }
}
