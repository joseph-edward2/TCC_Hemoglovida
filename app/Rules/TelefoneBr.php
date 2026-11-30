<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class TelefoneBr implements ValidationRule
{
    public static function normalizar(mixed $valor): string
    {
        return preg_replace('/\D+/', '', (string) $valor) ?? '';
    }

    public static function valido(mixed $valor): bool
    {
        $telefone = self::normalizar($valor);
        $tamanho = strlen($telefone);

        if ($tamanho !== 10 && $tamanho !== 11) {
            return false;
        }

        $ddd = (int) substr($telefone, 0, 2);

        if ($ddd < 11 || $ddd > 99) {
            return false;
        }

        return $tamanho !== 11 || $telefone[2] === '9';
    }

    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::valido($value)) {
            $fail('Informe um telefone válido com DDD.');
        }
    }
}
