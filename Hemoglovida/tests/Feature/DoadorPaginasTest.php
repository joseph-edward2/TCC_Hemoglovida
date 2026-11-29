<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('cadastro.html contem nome completo e data de nascimento', function () {
    $this->get('/usuario/cadastro.html')
        ->assertOk()
        ->assertSee('name="nome"', false)
        ->assertSee('id="data-nascimento"', false)
        ->assertSee('form-group--split', false)
        ->assertSee('js/usuario/validators.js', false);
});

test('login.html e confirmacao.html continuam acessiveis sem protecao', function () {
    $this->get('/usuario/login.html')->assertOk()->assertSee('id="cpf-telefone"', false);
    $this->get('/usuario/confirmacao.html')->assertOk()->assertSee('class="code-input"', false);
});

test('paginas do doador carregam o helper de API', function (string $pagina) {
    $this->get("/usuario/{$pagina}.html")
        ->assertOk()
        ->assertSee('js/usuario/api.js', false);
})->with([
    'cadastro',
    'login',
    'confirmacao',
    'recuperar-senha',
    'nova-senha',
    'conta',
    'pedidos',
    'dashboard',
    'caderneta',
]);

test('paginas do doador expoem erro geral para respostas sem campo', function (string $pagina) {
    $this->get("/usuario/{$pagina}.html")
        ->assertOk()
        ->assertSee('<p class="form-error" id="erro-form" role="alert" hidden></p>', false);
})->with([
    'cadastro',
    'login',
    'confirmacao',
    'recuperar-senha',
    'nova-senha',
    'conta',
    'pedidos',
    'dashboard',
    'caderneta',
]);

test('caderneta usa canvas QR local sem servico externo', function () {
    $this->get('/usuario/caderneta.html')
        ->assertOk()
        ->assertSee('js/usuario/vendor/qrcode.min.js', false)
        ->assertSee('id="qr-canvas"', false)
        ->assertSee('role="img"', false)
        ->assertSee('aria-label="QR Code da carteirinha de doador"', false)
        ->assertSee('id="qr-retry"', false)
        ->assertDontSee('id="qr-image"', false)
        ->assertDontSee('api.qrserver.com', false);
});

test('caderneta versiona assets locais', function () {
    $this->get('/usuario/caderneta.html')
        ->assertOk()
        ->assertSee('css/usuario/caderneta.css?v=', false)
        ->assertSee('js/usuario/vendor/qrcode.min.js?v=', false)
        ->assertSee('js/usuario/caderneta.js?v=', false);
});

test('caderneta tem estilo legivel para QR e impressao', function () {
    $css = (string) file_get_contents(public_path('css/usuario/caderneta.css'));

    expect($css)
        ->toContain('.id-card__qr canvas')
        ->toContain('image-rendering: pixelated')
        ->toContain('@media print');
});

test('dashboard mostra protocolo e acoes do proximo agendamento', function () {
    $this->get('/usuario/dashboard.html')
        ->assertOk()
        ->assertSee('id="agendamento-protocolo"', false)
        ->assertSee('id="agendamento-cancelar"', false)
        ->assertSee('id="agendamento-reagendar"', false);
});

test('pedidos mostra estado vazio e estrutura dos cards', function () {
    $this->get('/usuario/pedidos.html')
        ->assertOk()
        ->assertSee('id="pedidos-vazio"', false);
});

test('conta oferece upload e remocao de foto e logout', function () {
    $this->get('/usuario/conta.html')
        ->assertOk()
        ->assertSee('id="fotoInput"', false)
        ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
        ->assertSee('id="removerFoto"', false)
        ->assertSee('id="logoutBtn"', false)
        ->assertSee('<input type="text" id="sexoField"', false)
        ->assertSee('<input type="text" id="nascimentoField"', false)
        ->assertDontSee('images.unsplash.com', false);
});

test('login mostra mensagem de cadastro concluido', function () {
    $this->get('/usuario/login.html')
        ->assertOk()
        ->assertSee('id="cadastro-sucesso"', false)
        ->assertSee('class="form-success"', false);
});

test('cadastro linka termos e privacidade para paginas locais', function () {
    $this->get('/usuario/cadastro.html')
        ->assertOk()
        ->assertSee('href="/usuario/termos.html"', false)
        ->assertSee('href="/usuario/privacidade.html"', false);
});

test('termos e privacidade estao disponiveis', function (string $pagina, string $titulo) {
    $this->get("/usuario/{$pagina}.html")
        ->assertOk()
        ->assertSee($titulo)
        ->assertSee('css/usuario/legal.css?v=', false);
})->with([
    ['termos', 'Termos de Uso'],
    ['privacidade', 'Política de Privacidade'],
]);

test('dashboard pedidos conta e login versionam assets locais', function (string $pagina, array $assets) {
    $resposta = $this->get("/usuario/{$pagina}.html")->assertOk();

    foreach ($assets as $asset) {
        $resposta->assertSee($asset.'?v=', false);
    }
})->with([
    'dashboard' => ['dashboard', ['css/usuario/dashboard.css', 'js/usuario/dashboard.js']],
    'pedidos' => ['pedidos', ['css/usuario/pedidos.css', 'js/usuario/pedidos.js']],
    'conta' => ['conta', ['css/usuario/conta.css', 'js/usuario/conta.js']],
    'login' => ['login', ['css/usuario/login.css', 'js/usuario/login.js']],
]);
