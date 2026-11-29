<?php

use App\Models\Agendamento;
use App\Models\Doador;
use App\Models\Notificacao;
use App\Services\AvisoDoadorMail;
use App\Services\MensagensDoador;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

uses(RefreshDatabase::class);

function jpegComExif(): string
{
    $imagem = imagecreatetruecolor(10, 10);
    $recurso = fopen('php://temp', 'w+');
    imagejpeg($imagem, $recurso, 90);
    rewind($recurso);
    $jpeg = (string) stream_get_contents($recurso);
    fclose($recurso);
    imagedestroy($imagem);

    $tiff = 'MM'."\0*".pack('N', 8).pack('n', 1).pack('nnN', 0x0112, 3, 1).pack('n', 1).pack('n', 0).pack('N', 0);
    $exif = "Exif\0\0".$tiff;

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
}

test('perfil devolve cpf mascarado e nunca expoe senha ou hash', function () {
    $doador = doadorAutenticado();

    $this->getJson('/api/v1/doador/perfil')
        ->assertOk()
        ->assertJsonPath('data.nome_doador', $doador->nome_doador)
        ->assertJsonPath('data.cpf_doador', '***.***.***-'.substr($doador->cpf_doador, -2))
        ->assertJsonMissing(['senha_doador', 'password', 'foto_path', 'cpf_doador' => $doador->cpf_doador]);
});

test('perfil exige autenticacao', function () {
    $this->getJson('/api/v1/doador/perfil')->assertUnauthorized();
});

test('put perfil altera nome endereco e preferencias mas nao cpf ou tipo sanguineo', function () {
    $doador = doadorAutenticado();
    $tipo = $doador->tipo_sanguineo;

    $this->putJson('/api/v1/doador/perfil', [
        'nome_doador' => 'Ana Maria Souza',
        'endereco_doador' => 'Rua das Flores, 10',
        'preferencias' => [
            'alertas_hemocentros' => false,
            'lembretes_agendamento' => true,
            'campanhas_urgentes' => true,
            'novidades' => true,
        ],
    ])->assertOk()->assertJsonPath('data.nome_doador', 'Ana Maria Souza');

    $doador->refresh();
    expect($doador->cpf_doador)->not->toBe('Ana Maria Souza')
        ->and($doador->tipo_sanguineo)->toBe($tipo)
        ->and($doador->preferencias['novidades'])->toBeTrue();
});

test('put perfil rejeita chave desconhecida em preferencias', function () {
    doadorAutenticado();

    $this->putJson('/api/v1/doador/perfil', [
        'preferencias' => ['chave_invalida' => true],
    ])->assertUnprocessable()->assertInvalid(['preferencias']);
});

test('alterar email exige senha atual e avisa endereco antigo', function () {
    $doador = doadorAutenticado(['email_doador' => 'antigo@example.com']);
    Mail::fake();

    $this->putJson('/api/v1/doador/perfil/email', [
        'email_doador' => 'novo@example.com',
        'senha_atual' => 'errada',
    ])->assertUnprocessable();

    $this->putJson('/api/v1/doador/perfil/email', [
        'email_doador' => 'novo@example.com',
        'senha_atual' => 'Senha@123',
    ])->assertOk()->assertJsonPath('data.email_doador', 'novo@example.com');

    expect($doador->fresh()->email_doador)->toBe('novo@example.com');
    Mail::assertSent(AvisoDoadorMail::class, 1);
});

test('alterar telefone exige senha atual e valida ddd', function () {
    doadorAutenticado();

    $this->putJson('/api/v1/doador/perfil/telefone', [
        'fone_doador' => '00987654321',
        'senha_atual' => 'Senha@123',
    ])->assertUnprocessable()->assertInvalid(['fone_doador']);

    $this->putJson('/api/v1/doador/perfil/telefone', [
        'fone_doador' => '21988887777',
        'senha_atual' => 'Senha@123',
    ])->assertOk()->assertJsonPath('data.fone_doador', '21988887777');
});

test('alterar senha exige senha atual e invalida outras sessoes pelo carimbo', function () {
    $doador = doadorAutenticado();

    $this->putJson('/api/v1/doador/perfil/senha', [
        'senha_atual' => 'errada',
        'senha_doador' => 'NovaSenha@123',
        'senha_doador_confirmation' => 'NovaSenha@123',
    ])->assertUnprocessable();

    $this->putJson('/api/v1/doador/perfil/senha', [
        'senha_atual' => 'Senha@123',
        'senha_doador' => 'NovaSenha@123',
        'senha_doador_confirmation' => 'NovaSenha@123',
    ])->assertOk();

    expect($doador->fresh()->senha_alterada_em)->not->toBeNull();
    $this->assertTrue(Hash::check('NovaSenha@123', $doador->fresh()->getAuthPassword()));

    session()->put('doador_senha_carimbo', 'carimbo-antigo');
    $this->getJson('/api/v1/doador/perfil')->assertUnauthorized();
});

test('foto e aceita no disco privado e servida somente ao dono', function () {
    Storage::fake('local');
    $doador = doadorAutenticado();

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->image('foto.jpg', 120, 120),
    ])->assertOk()->assertJsonPath('data.tem_foto', true);

    $caminho = $doador->fresh()->foto_path;
    expect($caminho)->not->toBeNull();
    Storage::disk('local')->assertExists($caminho);

    $resposta = $this->get('/api/v1/doador/perfil/foto')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($resposta->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');

    $etag = $resposta->headers->get('ETag');
    expect($etag)->not->toBeEmpty();

    $notModified = $this->get('/api/v1/doador/perfil/foto', ['If-None-Match' => $etag])
        ->assertStatus(304)
        ->assertHeader('ETag', $etag);

    expect($notModified->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');

    $outro = Doador::factory()->create();
    Auth::guard('doador')->login($outro);
    session()->put('doador_senha_carimbo', $outro->getAuthPassword());
    $this->get('/api/v1/doador/perfil/foto')->assertNotFound();
});

test('foto enviada e regravada sem metadados exif', function () {
    Storage::fake('local');
    $doador = doadorAutenticado();

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->createWithContent('foto.jpg', jpegComExif()),
    ])->assertOk();

    $conteudo = (string) Storage::disk('local')->get($doador->fresh()->foto_path);
    $caminhoTemporario = tempnam(sys_get_temp_dir(), 'exif');
    file_put_contents($caminhoTemporario, $conteudo);
    $metadados = @exif_read_data($caminhoTemporario);
    @unlink($caminhoTemporario);

    expect(str_contains($conteudo, 'Exif'))->toBeFalse()
        ->and(isset($metadados['Orientation']))->toBeFalse();
});

test('foto antiga nao e apagada quando o envio falha', function () {
    Storage::fake('local');
    $discoReal = Storage::disk('local');
    $doador = doadorAutenticado(['foto_path' => 'fotos-perfil/antiga.jpg']);
    $discoReal->put('fotos-perfil/antiga.jpg', 'conteudo');

    $disco = Mockery::mock(Filesystem::class);
    $disco->shouldNotReceive('delete');
    $disco->shouldReceive('put')->once()->andThrow(new RuntimeException('falha no disco'));
    Storage::shouldReceive('disk')->with('local')->andReturn($disco);

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->image('foto.jpg', 120, 120),
    ])->assertStatus(500);

    expect($discoReal->exists('fotos-perfil/antiga.jpg'))->toBeTrue();
    expect($doador->fresh()->foto_path)->toBe('fotos-perfil/antiga.jpg');
});

test('foto rejeita svg e arquivo maior que dois megabytes', function () {
    Storage::fake('local');
    doadorAutenticado();

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->create('virus.svg', 10, 'image/svg+xml'),
    ])->assertUnprocessable()->assertInvalid(['foto']);

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->create('grande.jpg', 3000, 'image/jpeg'),
    ])->assertUnprocessable()->assertInvalid(['foto']);
});

test('foto pode ser removida', function () {
    Storage::fake('local');
    $doador = doadorAutenticado(['foto_path' => 'fotos-perfil/antiga.jpg']);
    Storage::disk('local')->put('fotos-perfil/antiga.jpg', 'conteudo');

    $this->deleteJson('/api/v1/doador/perfil/foto')->assertOk();
    expect($doador->fresh()->foto_path)->toBeNull();
    Storage::disk('local')->assertMissing('fotos-perfil/antiga.jpg');
});

test('exportar traz cpf completo mas nunca o hash da senha', function () {
    $doador = doadorAutenticado();
    Notificacao::factory()->for($doador)->create();

    $response = $this->getJson('/api/v1/doador/perfil/exportar')->assertOk();
    $response->assertJsonPath('data.cpf_doador', $doador->cpf_doador)
        ->assertJsonMissing(['senha_doador', 'password']);
    expect($response->json('data.notificacoes'))->toBeArray();
});

test('regra de senha usa configuracao em vez de env', function () {
    config()->set('hemoglovida.senha_vazada', false);
    expect(MensagensDoador::regraSenha()->appliedRules()['uncompromised'])->toBeFalse();

    config()->set('hemoglovida.senha_vazada', true);
    expect(MensagensDoador::regraSenha()->appliedRules()['uncompromised'])->toBeTrue();
});

test('perfil devolve nulo quando a senha nunca foi alterada', function () {
    doadorAutenticado(['senha_alterada_em' => null]);

    $valor = $this->getJson('/api/v1/doador/perfil')
        ->assertOk()
        ->json('data.dias_desde_ultima_alteracao_senha');

    expect($valor)->toBeNull();
});

test('perfil devolve dias desde alteracao da senha como inteiro', function () {
    $doador = doadorAutenticado(['senha_alterada_em' => now()->subDays(3)]);

    $valor = $this->getJson('/api/v1/doador/perfil')
        ->assertOk()
        ->json('data.dias_desde_ultima_alteracao_senha');

    expect($valor)->toBeInt()->toBe(3)
        ->and($doador->senha_alterada_em)->not->toBeNull();
});

test('alterar email com senha errada nao revela se o email existe', function () {
    $doador = doadorAutenticado(['email_doador' => 'antigo@example.com']);
    Doador::factory()->create(['email_doador' => 'ocupado@example.com']);
    Mail::fake();

    $novo = $this->putJson('/api/v1/doador/perfil/email', [
        'email_doador' => 'novo@example.com',
        'senha_atual' => 'errada',
    ])->assertUnprocessable();
    $existente = $this->putJson('/api/v1/doador/perfil/email', [
        'email_doador' => 'ocupado@example.com',
        'senha_atual' => 'errada',
    ])->assertUnprocessable();

    expect($novo->json('errors.senha_atual.0'))->toBe(MensagensDoador::SENHA_ATUAL_INCORRETA)
        ->and($existente->json('errors.senha_atual.0'))->toBe(MensagensDoador::SENHA_ATUAL_INCORRETA)
        ->and($novo->json('errors.email_doador'))->toBeNull()
        ->and($existente->json('errors.email_doador'))->toBeNull();

    $this->putJson('/api/v1/doador/perfil/email', [
        'email_doador' => 'ocupado@example.com',
        'senha_atual' => 'Senha@123',
    ])->assertUnprocessable()->assertJsonPath('errors.email_doador.0', 'Não foi possível alterar o dado informado.');

    $this->putJson('/api/v1/doador/perfil/email', [
        'email_doador' => str_repeat('a', 150).'@exemplo.com',
        'senha_atual' => 'Senha@123',
    ])->assertUnprocessable()->assertInvalid(['email_doador']);

    expect($doador->fresh()->email_doador)->toBe('antigo@example.com');
});

test('alterar telefone com senha errada nao revela se o numero existe', function () {
    $doador = doadorAutenticado();
    Doador::factory()->create(['fone_doador' => '21977776666']);

    $novo = $this->putJson('/api/v1/doador/perfil/telefone', [
        'fone_doador' => '21988887777',
        'senha_atual' => 'errada',
    ])->assertUnprocessable();
    $existente = $this->putJson('/api/v1/doador/perfil/telefone', [
        'fone_doador' => '21977776666',
        'senha_atual' => 'errada',
    ])->assertUnprocessable();

    expect($novo->json('errors.senha_atual.0'))->toBe(MensagensDoador::SENHA_ATUAL_INCORRETA)
        ->and($existente->json('errors.senha_atual.0'))->toBe(MensagensDoador::SENHA_ATUAL_INCORRETA)
        ->and($novo->json('errors.fone_doador'))->toBeNull()
        ->and($existente->json('errors.fone_doador'))->toBeNull();

    $this->putJson('/api/v1/doador/perfil/telefone', [
        'fone_doador' => '21977776666',
        'senha_atual' => 'Senha@123',
    ])->assertUnprocessable()->assertJsonPath('errors.fone_doador.0', 'Não foi possível alterar o dado informado.');

    expect($doador->fresh()->fone_doador)->not->toBe('21977776666');
});

test('tipo sanguineo e obrigatorio no banco', function () {
    $coluna = collect(DB::select('PRAGMA table_info(doadores)'))->firstWhere('name', 'tipo_sanguineo');

    expect($coluna)->not->toBeNull()
        ->and((int) $coluna->notnull)->toBe(1);
});

test('encerrar conta exige senha apaga dados do doador e preserva agendamentos', function () {
    Storage::fake('local');
    $doador = doadorAutenticado(['foto_path' => 'fotos-perfil/minha.jpg']);
    Storage::disk('local')->put('fotos-perfil/minha.jpg', 'conteudo');
    Notificacao::factory()->for($doador)->create();
    $agendamento = Agendamento::factory()->create(['cpf_doador' => $doador->cpf_doador]);

    $this->deleteJson('/api/v1/doador/conta', ['senha_atual' => 'errada'])->assertUnprocessable();
    $this->deleteJson('/api/v1/doador/conta', ['senha_atual' => 'Senha@123'])->assertOk();

    $this->assertDatabaseMissing('doadores', ['id' => $doador->id]);
    $this->assertDatabaseMissing('notificacoes', ['doador_id' => $doador->id]);
    $this->assertDatabaseHas('agendamentos', ['id' => $agendamento->id]);
    Storage::disk('local')->assertMissing('fotos-perfil/minha.jpg');
    $this->assertGuest('doador');
});
