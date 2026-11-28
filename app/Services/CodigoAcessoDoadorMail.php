<?php

namespace App\Services;

use Illuminate\Mail\Mailable;

class CodigoAcessoDoadorMail extends Mailable
{
    public function __construct(
        public readonly string $codigo,
        public readonly string $nomeDoador,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Seu código de acesso — Hemoglovida')
            ->html(
                '<p>Olá, '.e($this->nomeDoador).'.</p>'.
                '<p>Seu código de acesso é <strong>'.e($this->codigo).'</strong>.</p>'.
                '<p>Ele é válido por 10 minutos. Não compartilhe este código.</p>'.
                '<p>Se você não tentou entrar, ignore esta mensagem.</p>'
            );
    }
}
