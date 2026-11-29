<?php

use App\Models\Doador;
use App\Rules\Cpf;
use App\Services\CodigoAcessoDoadorMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('jornada completa do doador do cadastro ao logout', function () {
    Mail::fake();
    Storage::fake('local');

    $payload = [
        'nome_doador' => 'Maria da Silva',
        'email_doador' => 'maria.jornada@example.com',
        'cpf_doador' => Cpf::gerarValido(),
        'data_nasc_doador' => '1990-05-10',
        'tipo_sanguineo' => 'O+',
        'senha_doador' => 'Senha@123',
        'senha_doador_confirmation' => 'Senha@123',
        'fone_doador' => '11987654321',
        'sexo_doador' => 'F',
        'aceite_termos' => true,
    ];

    $this->get('/usuario/cadastro.html')->assertOk();
    $this->postJson('/api/v1/doador/cadastro', $payload)
        ->assertCreated()
        ->assertJsonPath('data.nome_doador', 'Maria da Silva')
        ->assertJsonMissing(['senha_doador']);

    $this->postJson('/api/v1/doador/login', [
        'identificador' => $payload['cpf_doador'],
        'senha_doador' => 'Senha@123',
    ])->assertOk()->assertJsonPath('data.destino', '***@example.com');
    $this->assertGuest('doador');

    $codigo = null;
    Mail::assertSent(CodigoAcessoDoadorMail::class, function (CodigoAcessoDoadorMail $mail) use (&$codigo): bool {
        $codigo = $mail->codigo;

        return true;
    });

    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => $codigo])
        ->assertOk()
        ->assertJsonPath('data.nome_doador', 'Maria da Silva');
    $this->assertAuthenticated('doador');

    $this->getJson('/api/v1/doador/perfil')
        ->assertOk()
        ->assertJsonPath('data.cpf_doador', '***.***.***-'.substr($payload['cpf_doador'], -2))
        ->assertJsonMissing(['senha_doador', 'password']);

    $this->putJson('/api/v1/doador/perfil', [
        'nome_doador' => 'Maria Silva Atualizada',
        'preferencias' => ['alertas_hemocentros' => false],
    ])->assertOk()->assertJsonPath('data.nome_doador', 'Maria Silva Atualizada');

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->image('perfil.jpg', 120, 120),
    ])->assertOk()->assertJsonPath('data.tem_foto', true);

    $this->get('/api/v1/doador/perfil/foto')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');

    $this->getJson('/api/v1/doador/qr')->assertOk()->assertJsonStructure(['data']);
    $this->get('/usuario/pedidos.html')->assertOk();

    $this->postJson('/api/v1/doador/logout')->assertOk();
    $this->assertGuest('doador');
    $this->getJson('/api/v1/doador/perfil')->assertUnauthorized();

    expect(Doador::query()->count())->toBe(1);
});
