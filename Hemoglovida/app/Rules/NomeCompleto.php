<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class NomeCompleto implements ValidationRule
{
    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Informe um nome completo válido.');

            return;
        }

        $nome = trim($value);
        $tamanho = mb_strlen($nome);

        if ($tamanho < 5 || $tamanho > 150) {
            $fail('O nome deve ter entre 5 e 150 caracteres.');

            return;
        }

        if (preg_match("/^[\p{L} .'\-]+$/u", $nome) !== 1) {
            $fail('O nome deve conter apenas letras, espaços, apóstrofo, hífen ou ponto.');

            return;
        }

        $palavras = preg_split('/\s+/u', $nome) ?: [];
        $palavrasValidas = array_filter($palavras, function (string $palavra): bool {
            return mb_strlen(preg_replace('/[^\p{L}]/u', '', $palavra) ?? '') >= 2;
        });

        if (count($palavrasValidas) < 2) {
            $fail('Informe nome e sobrenome.');
        }
    }
}
