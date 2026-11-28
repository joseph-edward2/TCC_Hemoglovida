<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('protecao desligada mantem paginas publicas', function () {
    config()->set('hemoglovida.proteger_paginas', false);

    $this->get('/usuario/dashboard.html')->assertOk();
    $this->get('/usuario/caderneta.html')->assertOk();
    $this->get('/usuario/conta.html')->assertOk();
    $this->get('/usuario/pedidos.html')->assertOk();
    $this->get('/usuario/confirmacao.html')->assertOk();
});

test('paginas protegidas enviam cabecalhos de seguranca', function () {
    config()->set('hemoglovida.proteger_paginas', false);

    foreach (['dashboard', 'caderneta', 'conta', 'pedidos'] as $pagina) {
        $this->get("/usuario/{$pagina}.html")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    $this->get('/usuario/index.html')
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('protecao ligada redireciona visitante para login', function () {
    config()->set('hemoglovida.proteger_paginas', true);

    $this->get('/usuario/dashboard.html')
        ->assertRedirect(route('usuario.login'));
});

test('protecao ligada permite doador autenticado com carimbo valido', function () {
    config()->set('hemoglovida.proteger_paginas', true);
    doadorAutenticado();

    $this->get('/usuario/dashboard.html')->assertOk();
});

test('protecao ligada desloga sessao com carimbo antigo', function () {
    config()->set('hemoglovida.proteger_paginas', true);
    doadorAutenticado();
    session()->put('doador_senha_carimbo', 'carimbo-antigo');

    $this->get('/usuario/conta.html')->assertRedirect(route('usuario.login'));
    $this->assertGuest('doador');
});

test('protecao ligada exige desafio de login ativo na confirmacao', function () {
    config()->set('hemoglovida.proteger_paginas', true);

    $this->get('/usuario/confirmacao.html')->assertRedirect(route('usuario.login'));

    session()->put('doador_login_desafio', [
        'doador_id' => 1,
        'hash' => 'hash-de-teste',
        'expira_em' => now()->addMinutes(5)->timestamp,
    ]);
    $this->get('/usuario/confirmacao.html')->assertOk();

    session()->put('doador_login_desafio', [
        'doador_id' => 1,
        'hash' => 'hash-de-teste',
        'expira_em' => now()->subMinute()->timestamp,
    ]);
    $this->get('/usuario/confirmacao.html')->assertRedirect(route('usuario.login'));
});

test('protecao ligada nao atinge login cadastro ou paginas congeladas', function () {
    config()->set('hemoglovida.proteger_paginas', true);

    $this->get('/usuario/login.html')->assertOk();
    $this->get('/usuario/cadastro.html')->assertOk();
    $this->get('/usuario/agendamentos.html')->assertOk();
    $this->get('/usuario/local.html')->assertOk();
});
