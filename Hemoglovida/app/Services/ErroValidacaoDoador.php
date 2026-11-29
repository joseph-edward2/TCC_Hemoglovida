<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ErroValidacaoDoador extends ValidationException
{
    public function __construct(string $campo, string $mensagem)
    {
        $validador = Validator::make([], []);
        $validador->errors()->add($campo, $mensagem);

        parent::__construct($validador);

        $this->message = $mensagem;
    }
}
