<?php

namespace App\Services;

use App\Models\Doador;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class MensagensDoador
{
    public const CADASTRO_DUPLICADO = 'Não foi possível concluir o cadastro com os dados informados';

    public const CREDENCIAIS_INVALIDAS = 'Credenciais inválidas';

    public const CODIGO_INVALIDO = 'Código inválido ou expirado.';

    public const RECUPERACAO_SENHA = 'Se o e-mail estiver cadastrado, enviaremos as instruções para redefinir sua senha.';

    public const SENHA_REDEFINIDA = 'Senha redefinida com sucesso.';

    public const SENHA_ATUAL_INCORRETA = 'Senha atual incorreta.';

    public static function exigirSenhaAtual(Doador $doador, ?string $senha): void
    {
        if (! is_string($senha) || ! Hash::check($senha, $doador->getAuthPassword())) {
            throw self::erroValidacao('senha_atual', self::SENHA_ATUAL_INCORRETA);
        }
    }

    public static function erroValidacao(string $campo, string $mensagem): ErroValidacaoDoador
    {
        return new ErroValidacaoDoador($campo, $mensagem);
    }

    public static function regraSenha(): Password
    {
        $regra = Password::min(8)->mixedCase()->numbers()->symbols();

        if (config('hemoglovida.senha_vazada', false)) {
            $regra->uncompromised();
        }

        return $regra;
    }
}
