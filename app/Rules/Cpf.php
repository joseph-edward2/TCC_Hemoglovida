<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class Cpf implements ValidationRule
{
    public static function normalizar(mixed $valor): string
    {
        return preg_replace('/\D+/', '', (string) $valor) ?? '';
    }

    public static function valido(mixed $valor): bool
    {
        $cpf = self::normalizar($valor);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($posicao = 9; $posicao <= 10; $posicao++) {
            $soma = 0;
            for ($indice = 0; $indice < $posicao; $indice++) {
                $soma += (int) $cpf[$indice] * ($posicao + 1 - $indice);
            }
            $digito = ($soma * 10) % 11;
            if ($digito === 10) {
                $digito = 0;
            }
            if ((int) $cpf[$posicao] !== $digito) {
                return false;
            }
        }

        return true;
    }

    public static function isValid(mixed $valor): bool
    {
        return self::valido($valor);
    }

    public static function gerarValido(): string
    {
        do {
            $base = (string) random_int(0, 999999999);
            $base = str_pad($base, 9, '0', STR_PAD_LEFT);
        } while (preg_match('/^(\d)\1{8}$/', $base) === 1);

        for ($posicao = 9; $posicao <= 10; $posicao++) {
            $soma = 0;
            for ($indice = 0; $indice < $posicao; $indice++) {
                $soma += (int) $base[$indice] * ($posicao + 1 - $indice);
            }
            $digito = ($soma * 10) % 11;
            $base .= (string) ($digito === 10 ? 0 : $digito);
        }

        return $base;
    }

    public static function mascarar(?string $cpf): string
    {
        $digitos = self::normalizar($cpf);

        if (strlen($digitos) !== 11) {
            return '***.***.***-**';
        }

        return '***.***.***-'.substr($digitos, -2);
    }

    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::valido($value)) {
            $fail('O CPF informado não é válido.');
        }
    }
}
