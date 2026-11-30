<?php

use App\Models\Doador;
use App\Services\CodigoAcessoDoadorMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Mockery;

uses(RefreshDatabase::class);

/**
 * @return callable(): Collection<int, array<string, mixed>>
 */
function registrosAuditoria(): callable
{
    $registros = collect();

    $logger = Mockery::mock();
    $logger->shouldReceive('info')
        ->andReturnUsing(function (string $mensagem, array $contexto) use ($registros): void {
            expect($mensagem)->toBe('doador.seguranca');
            $registros->push($contexto);
        });

    Log::shouldReceive('channel')->with('seguranca')->andReturn($logger);

    return fn () => $registros;
}

test('login com credenciais invalidas registra hash do identificador sem dados sensiveis', function () {
    $registros = registrosAuditoria();

    $this->postJson('/api/v1/doador/login', [
        'identificador' => '11987654321',
        'senha_doador' => 'Senha@123',
    ])->assertUnprocessable();

    $registro = $registros()->firstWhere('evento', 'doador.login.credenciais_invalidas');

    expect($registro)->not->toBeNull()
        ->and($registro['resultado'])->toBe('falha')
        ->and($registro['identificador_hash'])->toBe(mb_substr(hash('sha256', '11987654321'), 0, 16))
        ->and(json_encode($registro))->not->toContain('11987654321')->not->toContain('Senha@123');
});

test('login verificado e qr gerado registram auditoria sem expor o codigo', function () {
    Mail::fake();
    $doador = Doador::factory()->create();
    $registros = registrosAuditoria();

    $this->postJson('/api/v1/doador/login', [
        'identificador' => $doador->fone_doador,
        'senha_doador' => 'Senha@123',
    ])->assertOk();

    $codigo = null;
    Mail::assertSent(CodigoAcessoDoadorMail::class, function ($mail) use (&$codigo): bool {
        $codigo = $mail->codigo;

        return true;
    });

    $this->postJson('/api/v1/doador/login/codigo', ['codigo' => $codigo])->assertOk();
    $this->getJson('/api/v1/doador/qr')->assertOk();

    $eventos = $registros()->pluck('evento')->all();

    expect($eventos)->toContain('doador.login.codigo_verificado', 'doador.qr.gerado')
        ->and(json_encode($registros()->all()))->not->toContain((string) $codigo);
});

test('recuperacao e redefinicao de senha registram auditoria sem token nem senha', function () {
    Notification::fake();
    $doador = Doador::factory()->create();
    $registros = registrosAuditoria();

    $this->postJson('/api/v1/doador/senha/esqueci', ['email_doador' => $doador->email_doador])
        ->assertOk();
    $this->postJson('/api/v1/doador/senha/redefinir', [
        'email_doador' => $doador->email_doador,
        'token' => 'token-muito-secreto',
        'senha_doador' => 'NovaSenha@123',
        'senha_doador_confirmation' => 'NovaSenha@123',
    ])->assertUnprocessable();

    $eventos = $registros()->pluck('evento')->all();

    expect($eventos)->toContain('doador.senha.recuperacao_solicitada', 'doador.senha.redefinicao_falha')
        ->and(json_encode($registros()->all()))
        ->not->toContain('token-muito-secreto')
        ->not->toContain('NovaSenha@123');
});

test('alteracoes sensiveis do perfil registram auditoria sem expor novos valores', function () {
    Notification::fake();
    Mail::fake();
    $doador = doadorAutenticado();
    $registros = registrosAuditoria();

    $this->putJson('/api/v1/doador/perfil/email', [
        'email_doador' => 'novo-endereco@example.com',
        'senha_atual' => 'Senha@123',
    ])->assertOk();
    $this->putJson('/api/v1/doador/perfil/telefone', [
        'fone_doador' => '21988887777',
        'senha_atual' => 'Senha@123',
    ])->assertOk();
    $this->putJson('/api/v1/doador/perfil/senha', [
        'senha_atual' => 'Senha@123',
        'senha_doador' => 'NovaSenha@123',
        'senha_doador_confirmation' => 'NovaSenha@123',
    ])->assertOk();

    $eventos = $registros()->pluck('evento')->all();

    expect($eventos)->toContain(
        'doador.perfil.email_alterado',
        'doador.perfil.telefone_alterado',
        'doador.perfil.senha_alterada'
    )->and(json_encode($registros()->all()))
        ->not->toContain('novo-endereco@example.com')
        ->not->toContain('21988887777')
        ->not->toContain('NovaSenha@123');
});

test('foto e exclusao de conta registram auditoria sem expor caminhos', function () {
    Storage::fake('local');
    $doador = doadorAutenticado(['foto_path' => 'fotos-perfil/antiga.jpg']);
    Storage::disk('local')->put('fotos-perfil/antiga.jpg', 'conteudo');
    $registros = registrosAuditoria();

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->image('foto.jpg', 120, 120),
    ])->assertOk();
    $this->deleteJson('/api/v1/doador/perfil/foto')->assertOk();
    $this->deleteJson('/api/v1/doador/conta', ['senha_atual' => 'Senha@123'])->assertOk();

    $eventos = $registros()->pluck('evento')->all();

    expect($eventos)->toContain('doador.foto.enviada', 'doador.foto.removida', 'doador.conta.excluida')
        ->and(json_encode($registros()->all()))->not->toContain('fotos-perfil/antiga.jpg');
});
