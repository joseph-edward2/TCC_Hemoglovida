<?php

use App\Models\Doador;
use App\Models\Notificacao;
use App\Services\RedefinirSenhaDoadorNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Monolog\Handler\StreamHandler;

uses(RefreshDatabase::class);

/**
 * @return array<int, string>
 */
function paginasDoadorComCabecalhos(): array
{
    return [
        '/',
        '/usuario/index.html',
        '/usuario/cadastro.html',
        '/usuario/login.html',
        '/usuario/confirmacao.html',
        '/usuario/recuperar-senha.html',
        '/usuario/nova-senha.html',
        '/usuario/termos.html',
        '/usuario/privacidade.html',
        '/usuario/conta.html',
        '/usuario/pedidos.html',
        '/usuario/dashboard.html',
        '/usuario/caderneta.html',
    ];
}

test('paginas do doador enviam cabecalhos de seguranca e nao indexacao', function (string $uri) {
    $response = $this->get($uri);

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->not->toContain('images.unsplash.com');
    if (! in_array($uri, ['/', '/usuario/index.html'], true)) {
        expect($csp)->not->toContain('https://i.ibb.co');
    }

    $referrerEsperado = in_array($uri, ['/', '/usuario/index.html'], true)
        ? 'strict-origin-when-cross-origin'
        : 'no-referrer';
    $response->assertHeader('Referrer-Policy', $referrerEsperado);
})->with(paginasDoadorComCabecalhos());

test('home usa csp propria com assets locais e tiles do mapa', function () {
    $home = $this->get('/')->headers->get('Content-Security-Policy');
    $login = $this->get('/usuario/login.html')->headers->get('Content-Security-Policy');

    expect((string) $home)
        ->toContain("default-src 'self'")
        ->toContain('https://*.tile.openstreetmap.org')
        ->not->toContain('https://i.ibb.co')
        ->not->toContain('https://unpkg.com')
        ->not->toContain('https://cdn.jsdelivr.net')
        ->not->toContain('https://fonts.googleapis.com')
        ->not->toContain('https://fonts.gstatic.com');

    expect((string) $login)
        ->not->toContain('https://*.tile.openstreetmap.org')
        ->not->toContain('https://unpkg.com')
        ->not->toContain('https://cdn.jsdelivr.net');
});

test('views nao carregam fontes ou bibliotecas de cdns externas', function () {
    $arquivos = [];
    $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));

    foreach ($iterador as $arquivo) {
        if ($arquivo->isFile() && $arquivo->getExtension() === 'php') {
            $arquivos[] = $arquivo->getPathname();
        }
    }

    expect($arquivos)->not->toBeEmpty();

    foreach ($arquivos as $arquivo) {
        $conteudo = (string) file_get_contents($arquivo);

        expect($conteudo)->not->toContain('https://fonts.googleapis.com');
        expect($conteudo)->not->toContain('https://fonts.gstatic.com');
        expect($conteudo)->not->toContain('https://unpkg.com');
        expect($conteudo)->not->toContain('https://cdn.jsdelivr.net');
    }
});

test('configuracao da agenda nao injeta script inline', function () {
    $conteudo = (string) file_get_contents(resource_path('views/gestao/hemocentro/Hem_Agendamento.blade.php'));

    expect($conteudo)
        ->toContain('data-agenda=')
        ->not->toContain('<script>const agenda');
});

test('csp nao depende de variavel de ambiente enfraquecivel', function () {
    expect((string) file_get_contents(config_path('hemoglovida.php')))
        ->not->toContain('HEMOGLOVIDA_CSP_HTML');
});

test('respostas json da api do doador nao sao cacheaveis', function () {
    $resposta = $this->getJson('/api/v1/doador/perfil')
        ->assertHeader('Content-Security-Policy', "default-src 'none'");

    expect($resposta->headers->get('Cache-Control'))->toContain('no-store');
});

test('erro 404 usa pagina propria em portugues sem recursos externos', function () {
    config()->set('app.debug', false);

    $response = $this->get('/pagina-que-nao-existe');

    $response->assertNotFound()
        ->assertSee('Página não encontrada')
        ->assertDontSee('https://fonts.googleapis.com')
        ->assertDontSee('cdn.jsdelivr.net');
});

test('link de redefinicao usa o app url https mesmo quando a requisicao e http', function () {
    config()->set('app.url', 'https://hemoglovida.test');
    Notification::fake();

    $doador = Doador::factory()->create();
    $this->postJson('/api/v1/doador/senha/esqueci', ['email_doador' => $doador->email_doador])
        ->assertOk();

    Notification::assertSentTo($doador, RedefinirSenhaDoadorNotification::class, function (RedefinirSenhaDoadorNotification $notification) use ($doador): bool {
        $url = $notification->toMail($doador)->actionUrl;

        return str_starts_with($url, 'https://hemoglovida.test/usuario/nova-senha.html?token=');
    });
});

test('log de seguranca redaciona dados sensiveis', function () {
    $caminho = storage_path('logs/teste-seguranca.log');
    @unlink($caminho);
    config()->set('logging.channels.seguranca.handler', StreamHandler::class);
    config()->set('logging.channels.seguranca.handler_with', ['stream' => $caminho]);
    Log::forgetChannel('seguranca');

    Log::channel('seguranca')->info('evento de teste', [
        'email_doador' => 'maria.secreta@example.com',
        'senha_doador' => 'SenhaSuperSecreta@123',
        'cpf_doador' => '123.456.789-09',
        'codigo' => '123456',
        'token' => 'token-super-secreto',
        'identificador' => '11987654321',
    ]);

    $conteudo = (string) @file_get_contents($caminho);
    @unlink($caminho);

    expect($conteudo)
        ->toContain('evento de teste')
        ->not->toContain('maria.secreta@example.com')
        ->not->toContain('SenhaSuperSecreta@123')
        ->not->toContain('123.456.789-09')
        ->not->toContain('123456')
        ->not->toContain('token-super-secreto')
        ->not->toContain('11987654321');
});

test('comando de preflight aponta bloqueador externo na api de agendamentos', function () {
    $this->artisan('hemoglovida:preflight')
        ->expectsOutputToContain('BLOQUEADOR EXTERNO')
        ->assertSuccessful();
});

test('preflight exige hsts quando a aplicacao esta em producao', function () {
    $this->app->detectEnvironment(fn () => 'production');
    config()->set('app.url', 'https://hemoglovida.test');
    config()->set('hemoglovida.seguranca.hsts', false);

    $this->artisan('hemoglovida:preflight')
        ->expectsOutputToContain('FALHA: HSTS habilitado em produ')
        ->assertFailed();
});

test('comando de limpeza remove notificacoes antigas e preserva recentes', function () {
    $doador = Doador::factory()->create();
    $antiga = Notificacao::factory()->for($doador, 'doador')->create([
        'created_at' => now()->subDays(95),
    ]);
    $recente = Notificacao::factory()->for($doador, 'doador')->create([
        'created_at' => now()->subDay(),
    ]);

    $this->artisan('hemoglovida:limpar-notificacoes', ['--dias' => 90])
        ->expectsOutputToContain('1 notificacao(oes) removida(s)')
        ->assertSuccessful();

    expect(Notificacao::query()->find($antiga->id))->toBeNull()
        ->and(Notificacao::query()->find($recente->id))->not->toBeNull();
});

test('robots.txt bloqueia areas privadas e api', function () {
    $conteudo = (string) file_get_contents(public_path('robots.txt'));

    expect($conteudo)
        ->toContain('Disallow: /usuario/')
        ->toContain('Disallow: /api/');
});
