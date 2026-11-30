<?php

use App\Http\Controllers\Api\V1\Doador\FotoController;
use App\Http\Requests\Doador\UploadFotoRequest;
use App\Models\Doador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('upload de foto retorna 503 quando gd indisponivel', function () {
    Storage::fake('local');
    config()->set('hemoglovida.foto.force_gd_unavailable', true);
    $registros = collect();
    $logger = Mockery::mock();
    $logger->shouldReceive('info')->andReturnUsing(function (string $msg, array $ctx) use ($registros) {
        if ($msg === 'doador.seguranca') {
            $registros->push($ctx);
        }
    });
    Log::shouldReceive('channel')->with('seguranca')->andReturn($logger);
    doadorAutenticado();

    $this->postJson('/api/v1/doador/perfil/foto', [
        'foto' => UploadedFile::fake()->image('foto.jpg', 120, 120),
    ])->assertStatus(503);

    $registro = $registros->firstWhere('evento', 'doador.foto.enviada');
    expect($registro)->not->toBeNull()
        ->and($registro['resultado'] ?? null)->toBe('indisponivel');
});

test('hsts nao inclui includeSubDomains e so aparece em producao https', function () {
    config()->set('hemoglovida.seguranca.hsts', true);
    config()->set('hemoglovida.seguranca.hsts_max_age', 0);
    config()->set('hemoglovida.proteger_paginas', false);

    $local = $this->get('/usuario/login.html');
    $local->assertHeaderMissing('Strict-Transport-Security');

    $this->app->detectEnvironment(fn () => 'production');
    $https = $this->get('https://hemoglovida.test/usuario/login.html');
    $hsts = (string) $https->headers->get('Strict-Transport-Security');
    expect($hsts)->toBe('max-age=31536000');
});

test('etag da foto usa hash do conteudo', function () {
    Storage::fake('local');
    $doador = doadorAutenticado(['foto_path' => 'fotos-perfil/foto.jpg']);
    $conteudo = 'conteudo-foto';
    Storage::disk('local')->put('fotos-perfil/foto.jpg', $conteudo);

    $resposta = $this->get('/api/v1/doador/perfil/foto')->assertOk();
    $esperado = '"'.hash('sha256', $conteudo).'"';

    expect($resposta->headers->get('ETag'))->toBe($esperado);

    $this->get('/api/v1/doador/perfil/foto', ['If-None-Match' => $esperado])->assertStatus(304);

    $outro = Doador::factory()->create();
    $this->actingAs($outro, 'doador');
    session()->put('doador_senha_carimbo', $outro->getAuthPassword());
    $this->get('/api/v1/doador/perfil/foto')->assertNotFound();
});

test('upload de foto e atomico quando persistencia no banco falha', function () {
    Storage::fake('local');
    $doador = doadorAutenticado(['foto_path' => 'fotos-perfil/antiga.jpg']);
    Storage::disk('local')->put('fotos-perfil/antiga.jpg', 'antiga');

    $original = $doador->getAttributes();
    $doadorMock = Mockery::mock($doador)->makePartial();
    $doadorMock->shouldReceive('update')->once()->andThrow(new RuntimeException('falha no banco'));
    $doadorMock->setRawAttributes($original, true);

    $request = Request::create('/api/v1/doador/perfil/foto', 'POST');
    $request->setUserResolver(fn () => $doadorMock);
    $request->setLaravelSession(app('session.store'));
    $request->files->set('foto', UploadedFile::fake()->image('nova.jpg', 120, 120));

    $formRequest = UploadFotoRequest::createFrom($request);
    $formRequest->setContainer(app())->setRedirector(app('redirect'));
    $formRequest->setUserResolver(fn () => $doadorMock);
    $formRequest->validateResolved();

    $controller = app(FotoController::class);

    expect(fn () => $controller->store($formRequest))->toThrow(RuntimeException::class, 'falha no banco');

    expect($doador->fresh()->foto_path)->toBe('fotos-perfil/antiga.jpg');
    expect(Storage::disk('local')->exists('fotos-perfil/antiga.jpg'))->toBeTrue();

    $arquivos = collect(Storage::disk('local')->files('fotos-perfil'));
    expect($arquivos)->toHaveCount(1)
        ->and($arquivos->first())->toBe('fotos-perfil/antiga.jpg');
});
