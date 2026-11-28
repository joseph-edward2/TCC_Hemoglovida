<?php

namespace App\Services;

use Illuminate\Mail\Mailable;

class AvisoDoadorMail extends Mailable
{
    public function __construct(
        public readonly string $assunto,
        public readonly string $mensagem,
    ) {}

    public function build(): self
    {
        return $this
            ->subject($this->assunto)
            ->html('<p>'.nl2br(e($this->mensagem)).'</p>');
    }
}
