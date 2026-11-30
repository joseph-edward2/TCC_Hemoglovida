<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class SanitizarDadosSensiveis implements ProcessorInterface
{
    /**
     * @var array<int, string>
     */
    private const CHAVES_SENSIVEIS = [
        'senha',
        'password',
        'codigo',
        'code',
        'token',
        'cpf',
        'email',
        'fone',
        'telefone',
        'identificador',
        'authorization',
        'cookie',
        'session',
        'cartao',
        'card',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            context: $this->sanitizar($record->context),
            extra: $this->sanitizar($record->extra),
            message: $this->sanitizarTexto($record->message),
        );
    }

    private function sanitizar(mixed $valor): mixed
    {
        if (! is_array($valor)) {
            return is_string($valor) ? $this->sanitizarTexto($valor) : $valor;
        }

        $resultado = [];
        foreach ($valor as $chave => $item) {
            $resultado[$chave] = $this->eSensivel((string) $chave)
                ? '[REDACTED]'
                : $this->sanitizar($item);
        }

        return $resultado;
    }

    private function eSensivel(string $chave): bool
    {
        $chave = mb_strtolower($chave);

        foreach (self::CHAVES_SENSIVEIS as $sensivel) {
            if (str_contains($chave, $sensivel)) {
                return true;
            }
        }

        return false;
    }

    private function sanitizarTexto(string $texto): string
    {
        $texto = preg_replace('/[\w.+-]+@[\w.-]+\.[a-zA-Z]{2,}/', '[REDACTED]', $texto) ?? $texto;
        $texto = preg_replace('/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/', '[REDACTED]', $texto) ?? $texto;
        $texto = preg_replace('/\b\d{10,11}\b/', '[REDACTED]', $texto) ?? $texto;

        return $texto;
    }
}
