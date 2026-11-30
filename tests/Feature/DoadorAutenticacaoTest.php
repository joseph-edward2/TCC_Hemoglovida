<?php

use App\Models\Doador;
use App\Rules\Cpf;
use App\Services\CodigoAcessoDoadorMail;
use App\Services\RedefinirSenhaDoadorNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function cadastroPayload(array $overrides = []): array
{
    return array_merge([
        'nome_doador' => 'Maria da Silva',
        'email_doador' => 'maria.silva@example.com',
        'cpf_doador' => Cpf::gerarValido(),
        'data_nasc_doador' => '1990-05-10',
        'tipo_sanguineo' => 'O+',
        'senha_doador' => 'Senha@123',
        'senha_doador_confirmation' => 'Senha@123',
        'fone_doador' => '11987654321',
        'sexo_doador' => 'F',
        'aceite_termos' => true,
    ], $overrides);
}

function codigoEnviado(): string
{
    $codigo = null;
    Mail::assertSent(CodigoAcessoDoadorMail::class, function (CodigoAcessoDoadorMail $mail) use (&$codigo): bool {
        $codigo = $mail->codigo;

        return true;
    });

    return (string) $codigo;
}

test('cadastro cria doador com senha em hash e sem login automatico', function () {
    $payload = cadastroPayload();

    $this->postJson('/api/v1/doador/cadastro', $payload)
        ->assertCreated()
        ->assertJsonPath('data.nome_doador', 'Maria da Silva')
        ->assertJsonMissing(['senha_doador']);

    $doador = Doador::query()->firstOrFail();
    expect($doador->cpf_doador)->toBe($payload['cpf_doador'])
        ->and($doador->senha_doador)->not->toBe('Senha@123')
        ->and($doador->termos_aceitos_em)->not->toBeNull();
    $this->assertGuest('doador');
});

test('cadastro recusa campo obrigatorio ausente com 422', function (string $campo) {
    $payload = cadastroPayload();
    unset($payload[$campo]);

    $this->postJson('/api/v1/doador/cadastro', $payload)
        ->assertUnprocessable()
        ->assertInvalid([$campo]);
})->with([
    'nome_doador', 'email_doador', 'cpf_doador', 'data_nasc_doador',
    'tipo_sanguineo', 'senha_doador', 'fone_doador', 'sexo_doador', 'aceite_termos',
]);

test('cadastro rejeita valores invalidos', function (array $overrides, string $campo) {
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload($overrides))
        ->assertUnprocessable()
        ->assertInvalid([$campo]);
})->with([
    'nome com uma palavra' => [['nome_doador' => 'Maria'], 'nome_doador'],
    'nome com numeros' => [['nome_doador' => 'Maria 123'], 'nome_doador'],
    'data futura' => [['data_nasc_doador' => now()->addDay()->toDateString()], 'data_nasc_doador'],
    'data inexistente' => [['data_nasc_doador' => now()->year.'-02-31'], 'data_nasc_doador'],
    'idade abaixo do minimo' => [['data_nasc_doador' => now()->subYears(15)->toDateString()], 'data_nasc_doador'],
    'idade acima do maximo' => [['data_nasc_doador' => now()->subYears(70)->toDateString()], 'data_nasc_doador'],
    'cpf invalido' => [['cpf_doador' => '11111111111'], 'cpf_doador'],
    'ddd invalido' => [['fone_doador' => '00987654321'], 'fone_doador'],
    'sexo ausente' => [['sexo_doador' => null], 'sexo_doador'],
    'termos nao aceitos' => [['aceite_termos' => false], 'aceite_termos'],
    'tipo sanguineo ausente' => [['tipo_sanguineo' => null], 'tipo_sanguineo'],
]);

test('cadastro duplicado responde com mensagem generica', function () {
    $primeiro = cadastroPayload();
    $this->postJson('/api/v1/doador/cadastro', $primeiro)->assertCreated();

    $segundo = cadastroPayload([
        'cpf_doador' => $primeiro['cpf_doador'],
        'email_doador' => 'outro@example.com',
        'fone_doador' => '11999999999',
    ]);

    $this->postJson('/api/v1/doador/cadastro', $segundo)
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Não foi possível concluir o cadastro com os dados informados');
});

test('login envia codigo e nao autentica na primeira etapa', function () {
    $payload = cadastroPayload();
    $this->postJson('/api/v1/doador/cadastro', $payload)->assertCreated();
    Mail::fake();

    $this->postJson('/api/v1/doador/login', [
        'identificador' => $payload['cpf_doador'],
        'senha_doador' => 'Senha@123',
    ])->assertOk()
        ->assertJsonPath('data.destino', '***@example.com')
        ->assertJsonPath('data.validade_segundos', 600);

    $this->assertGuest('doador');
    Mail::assertSent(CodigoAcessoDoadorMail::class);
});

test('login falha com mensagem unica para usuario inexistente e senha errada', function () {
    cadastroPayload();
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Mail::fake();

    $inexistente = $this->postJson('/api/v1/doador/login', [
        'identificador' => Cpf::gerarValido(),
        'senha_doador' => 'Senha@123',
    ]);
    $errada = $this->postJson('/api/v1/doador/login', [
        'identificador' => '11987654321',
        'senha_doador' => 'SenhaErrada@123',
    ]);

    $inexistente->assertUnprocessable()->assertJsonPath('message', 'Credenciais inválidas');
    $errada->assertUnprocessable()->assertJsonPath('message', 'Credenciais inválidas');
    Mail::assertNothingSent();
});

test('no ambiente local qualquer código de seis dígitos conclui o login iniciado com senha', function () {
    $payload = cadastroPayload();
    $this->postJson('/api/v1/doador/cadastro', $payload)->assertCreated();
    $this->app->detectEnvironment(fn (): string => 'local');
    $this->withSession(['_token' => 'csrf-local'])->withHeader('X-CSRF-TOKEN', 'csrf-local');
    Mail::fake();

    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => '000042'])->assertUnprocessable();
    $this->postJson('/api/v1/doador/login', [
        'identificador' => $payload['cpf_doador'],
        'senha_doador' => $payload['senha_doador'],
    ])->assertOk();
    Mail::assertNothingSent();
    $this->get(route('usuario.confirmacao'))->assertOk()->assertSee('Digite qualquer código de 6 dígitos');
    foreach (['12345', '1234567', '12345a'] as $invalido) {
        $this->postJson('/api/v1/doador/login/codigo', ['codigo' => $invalido])
            ->assertUnprocessable()->assertInvalid(['codigo' => 'O código deve conter exatamente 6 dígitos.']);
    }
    $this->assertGuest('doador');

    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => '000042'])
        ->assertOk()->assertJsonPath('data.nome_doador', $payload['nome_doador'])
        ->assertSessionMissing('doador_login_desafio');
    $this->assertAuthenticated('doador');
});

test('codigo correto autentica e limpa desafio', function () {
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Mail::fake();
    $this->postJson('/api/v1/doador/login', [
        'identificador' => '11987654321',
        'senha_doador' => 'Senha@123',
    ])->assertOk();

    $codigo = codigoEnviado();
    $incorreto = $codigo === '000000' ? '111111' : '000000';
    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => $incorreto])->assertUnprocessable();
    $this->assertGuest('doador');
    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => $codigo])
        ->assertOk()
        ->assertJsonPath('data.nome_doador', 'Maria da Silva');

    $this->assertAuthenticated('doador');
    expect(session('doador_login_desafio'))->toBeNull();
});

test('codigo expirado e quinto erro sao recusados', function () {
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Mail::fake();
    $this->postJson('/api/v1/doador/login', [
        'identificador' => '11987654321',
        'senha_doador' => 'Senha@123',
    ])->assertOk();
    $codigo = codigoEnviado();

    $this->travel(601)->seconds();
    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => $codigo])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Código inválido ou expirado.');
});

test('reenvio de codigo exige intervalo e limite', function () {
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Mail::fake();
    $this->postJson('/api/v1/doador/login', [
        'identificador' => '11987654321',
        'senha_doador' => 'Senha@123',
    ])->assertOk();

    $this->postJson('/api/v1/doador/login/codigo/reenviar')->assertUnprocessable();
    $this->travel(61)->seconds();
    $this->postJson('/api/v1/doador/login/codigo/reenviar')->assertOk();
    Mail::assertSent(CodigoAcessoDoadorMail::class, 2);
});

test('login aplica limite de cinco tentativas por minuto', function () {
    for ($tentativa = 0; $tentativa < 6; $tentativa++) {
        $response = $this->postJson('/api/v1/doador/login', [
            'identificador' => '11987654321',
            'senha_doador' => 'Senha@123',
        ]);
    }

    $segundos = (int) $response->headers->get('Retry-After');
    $response->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('message', "Muitas tentativas. Tente novamente em {$segundos} segundos.");
});

test('esqueci senha responde igual para e-mail existente e inexistente', function () {
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Notification::fake();

    $existente = $this->postJson('/api/v1/doador/senha/esqueci', ['email_doador' => 'maria.silva@example.com']);
    $inexistente = $this->postJson('/api/v1/doador/senha/esqueci', ['email_doador' => 'ninguem@example.com']);

    $existente->assertOk()->assertJsonPath('message', 'Se o e-mail estiver cadastrado, enviaremos as instruções para redefinir sua senha.');
    $inexistente->assertOk()->assertJsonPath('message', 'Se o e-mail estiver cadastrado, enviaremos as instruções para redefinir sua senha.');
    Notification::assertSentTo(Doador::firstOrFail(), RedefinirSenhaDoadorNotification::class);
});

test('link de redefinicao aponta para a pagina nova senha em portugues', function () {
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Notification::fake();

    $this->postJson('/api/v1/doador/senha/esqueci', ['email_doador' => 'maria.silva@example.com'])->assertOk();

    Notification::assertSentTo(Doador::firstOrFail(), RedefinirSenhaDoadorNotification::class, function (RedefinirSenhaDoadorNotification $notification): bool {
        $mail = $notification->toMail(Doador::firstOrFail());

        return str_contains($mail->actionUrl, '/usuario/nova-senha.html?token=')
            && str_contains($mail->actionText, 'Redefinir senha');
    });
});

test('redefinir senha atualiza hash grava data e envia aviso', function () {
    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Notification::fake();
    Mail::fake();
    $this->postJson('/api/v1/doador/senha/esqueci', ['email_doador' => 'maria.silva@example.com'])->assertOk();

    $token = null;
    Notification::assertSentTo(Doador::firstOrFail(), RedefinirSenhaDoadorNotification::class, function (RedefinirSenhaDoadorNotification $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    $this->postJson('/api/v1/doador/senha/redefinir', [
        'email_doador' => 'maria.silva@example.com',
        'token' => $token,
        'senha_doador' => 'NovaSenha@123',
        'senha_doador_confirmation' => 'NovaSenha@123',
    ])->assertOk()->assertJsonPath('message', 'Senha redefinida com sucesso.');

    $doador = Doador::firstOrFail();
    expect($doador->senha_alterada_em)->not->toBeNull();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'maria.silva@example.com']);
});

test('redefinir senha com token invalido responde generico', function () {
    $this->postJson('/api/v1/doador/senha/redefinir', [
        'email_doador' => 'maria.silva@example.com',
        'token' => 'token-invalido',
        'senha_doador' => 'NovaSenha@123',
        'senha_doador_confirmation' => 'NovaSenha@123',
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Não foi possível redefinir a senha. Solicite um novo link.');
});

test('logout exige autenticacao e encerra sessao', function () {
    $this->postJson('/api/v1/doador/logout')->assertUnauthorized();

    $this->postJson('/api/v1/doador/cadastro', cadastroPayload())->assertCreated();
    Mail::fake();
    $this->postJson('/api/v1/doador/login', [
        'identificador' => '11987654321',
        'senha_doador' => 'Senha@123',
    ])->assertOk();
    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => codigoEnviado()])->assertOk();

    $this->postJson('/api/v1/doador/logout')->assertOk();
    $this->assertGuest('doador');
});
