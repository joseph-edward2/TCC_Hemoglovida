<?php

use App\Models\Doador;
use App\Models\Gestao\Hemocentro;
use App\Models\Notificacao;
use App\Services\AlertasParaDoadoresService;
use App\Services\NotificacaoService;
use Database\Seeders\DoadorDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('notificacoes sao paginadas com padrao de dez e limite de vinte', function () {
    $doador = doadorAutenticado();
    Notificacao::factory()->for($doador)->count(12)->create(['lida_em' => null]);

    $resposta = $this->getJson('/api/v1/doador/notificacoes')->assertOk();
    expect($resposta->json('data'))->toHaveCount(10);
    expect($resposta->json('meta.total'))->toBe(12);

    $this->getJson('/api/v1/doador/notificacoes?per_page=100')->assertUnprocessable();
    $this->getJson('/api/v1/doador/notificacoes?per_page=20')->assertOk();
});

test('notificacoes podem ser filtradas por leitura e tipo', function () {
    $doador = doadorAutenticado();
    Notificacao::factory()->for($doador)->create(['tipo' => 'campanha', 'lida_em' => now()]);
    Notificacao::factory()->for($doador)->create(['tipo' => 'alerta_estoque', 'lida_em' => null]);

    $lidas = $this->getJson('/api/v1/doador/notificacoes?lida=true')->assertOk();
    expect($lidas->json('data'))->toHaveCount(1);
    expect($lidas->json('data.0.tipo'))->toBe('campanha');

    $naoLidas = $this->getJson('/api/v1/doador/notificacoes?tipo=alerta_estoque&lida=false')->assertOk();
    expect($naoLidas->json('data'))->toHaveCount(1);
    expect($naoLidas->json('data.0.tipo'))->toBe('alerta_estoque');

    $this->getJson('/api/v1/doador/notificacoes?tipo=inexistente')->assertUnprocessable();
});

test('notificacao de outro doador nao pode ser vista alterada ou removida', function () {
    $doador = doadorAutenticado();
    $alheia = Notificacao::factory()->create();

    $this->getJson("/api/v1/doador/notificacoes/{$alheia->id}")->assertNotFound();
    $this->postJson("/api/v1/doador/notificacoes/{$alheia->id}/ler")->assertNotFound();
    $this->deleteJson("/api/v1/doador/notificacoes/{$alheia->id}")->assertNotFound();

    expect(Notificacao::query()->find($alheia->id))->not->toBeNull();
    expect($doador->notificacoes()->count())->toBe(0);
});

test('notificacao pode ser marcada como lida e removida', function () {
    $doador = doadorAutenticado();
    $notificacao = Notificacao::factory()->for($doador)->create(['lida_em' => null]);

    $this->postJson("/api/v1/doador/notificacoes/{$notificacao->id}/ler")
        ->assertOk()
        ->assertJsonPath('data.lida', true);

    expect($notificacao->fresh()->lida_em)->not->toBeNull();

    $this->deleteJson("/api/v1/doador/notificacoes/{$notificacao->id}")->assertOk();
    $this->assertDatabaseMissing('notificacoes', ['id' => $notificacao->id]);
});

test('marcar todas como lidas so altera as nao lidas e contador acompanha', function () {
    $doador = doadorAutenticado();
    Notificacao::factory()->for($doador)->count(3)->create(['lida_em' => null]);
    Notificacao::factory()->for($doador)->create(['lida_em' => now()]);
    $expirada = Notificacao::factory()->for($doador)->create([
        'lida_em' => null,
        'dados' => ['expira_em' => now()->subDay()->toIso8601String()],
    ]);

    $this->getJson('/api/v1/doador/notificacoes/nao-lidas/count')
        ->assertOk()
        ->assertJsonPath('data.nao_lidas', 3);

    $this->postJson('/api/v1/doador/notificacoes/ler-todas')
        ->assertOk()
        ->assertJsonPath('data.alteradas', 3);

    $this->getJson('/api/v1/doador/notificacoes/nao-lidas/count')
        ->assertOk()
        ->assertJsonPath('data.nao_lidas', 0);

    expect($expirada->fresh()->lida_em)->toBeNull();
});

test('rotas de pedidos-doacao nao existem mais', function () {
    doadorAutenticado();

    $this->getJson('/api/v1/doador/pedidos-doacao')->assertNotFound();
    $this->postJson('/api/v1/doador/pedidos-doacao', [])->assertNotFound();
    $this->getJson('/api/v1/doador/pedidos-doacao/1')->assertNotFound();
    $this->postJson('/api/v1/doador/pedidos-doacao/1/cancelar')->assertNotFound();
});

test('notificacoes filtram por urgencia tipo sanguineo e pagina com resumo', function () {
    $doador = doadorAutenticado();
    $dadosBase = [
        'tipo_sanguineo' => 'O+',
        'instituicao' => 'Hemocentro Central',
        'motivo' => 'Reposicao de estoque',
        'meta_doadores' => 10,
        'doadores_atuais' => 2,
        'cidade' => 'Rio de Janeiro',
        'uf' => 'RJ',
    ];

    $critica = Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'dados' => [...$dadosBase, 'urgencia' => 'critico'],
        'created_at' => now()->subDays(3),
    ]);
    $urgente = Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'dados' => [...$dadosBase, 'urgencia' => 'urgente'],
        'created_at' => now()->subDays(2),
    ]);
    $rotina = Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'dados' => [...$dadosBase, 'urgencia' => 'rotina'],
        'created_at' => now()->subDay(),
    ]);
    Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'dados' => [...$dadosBase, 'tipo_sanguineo' => 'A+', 'urgencia' => 'critico'],
    ]);

    $filtrada = $this->getJson('/api/v1/doador/notificacoes?urgencia=critico&tipo_sanguineo=O%2B&per_page=1')
        ->assertOk();

    expect($filtrada->json('data'))->toHaveCount(1)
        ->and($filtrada->json('data.0.id'))->toBe($critica->id)
        ->and($filtrada->json('meta.total'))->toBe(1)
        ->and($filtrada->json('meta_resumo.total'))->toBe(1)
        ->and($filtrada->json('meta_resumo.criticos'))->toBe(1);

    $todas = $this->getJson('/api/v1/doador/notificacoes')->assertOk();

    expect($todas->json('data.0.dados.tipo_sanguineo'))->toBe('A+')
        ->and($todas->json('data.0.dados.urgencia'))->toBe('critico')
        ->and($todas->json('data.1.id'))->toBe($critica->id)
        ->and($todas->json('data.2.id'))->toBe($rotina->id)
        ->and($todas->json('data.3.id'))->toBe($urgente->id)
        ->and($todas->json('meta_resumo.total'))->toBe(4)
        ->and($todas->json('meta_resumo.criticos'))->toBe(2);

    $this->getJson('/api/v1/doador/notificacoes?per_page=2&page=2')
        ->assertOk()
        ->assertJsonPath('data.0.id', $rotina->id);

    $this->getJson('/api/v1/doador/notificacoes?urgencia=inexistente')->assertUnprocessable();
    $this->getJson('/api/v1/doador/notificacoes?tipo_sanguineo=Z%2B')->assertUnprocessable();
    $this->getJson('/api/v1/doador/notificacoes?page=0')->assertUnprocessable();
});

test('notificacoes filtram por cidade e raio de distancia', function () {
    $doador = doadorAutenticado();
    $dadosBase = [
        'tipo' => 'pedido_doacao',
        'tipo_sanguineo' => 'O+',
        'instituicao' => 'Hemocentro Central',
        'motivo' => 'Reposicao de estoque',
        'urgencia' => 'urgente',
        'meta_doadores' => 10,
        'doadores_atuais' => 2,
    ];

    $saoPaulo = Notificacao::factory()->for($doador)->create([
        'dados' => [...$dadosBase, 'cidade' => 'São Paulo', 'uf' => 'SP'],
    ]);
    $guarulhos = Notificacao::factory()->for($doador)->create([
        'dados' => [...$dadosBase, 'cidade' => 'Guarulhos', 'uf' => 'SP'],
    ]);
    Notificacao::factory()->for($doador)->create([
        'dados' => [...$dadosBase, 'cidade' => 'Rio de Janeiro', 'uf' => 'RJ'],
    ]);

    $cidade = $this->getJson('/api/v1/doador/notificacoes?'.http_build_query(['cidade' => 'São Paulo']))
        ->assertOk();
    expect($cidade->json('data'))->toHaveCount(1)
        ->and($cidade->json('data.0.id'))->toBe($saoPaulo->id);

    $raioCurto = $this->getJson('/api/v1/doador/notificacoes?'.http_build_query(['cidade' => 'São Paulo', 'raio_km' => 10]))
        ->assertOk();
    expect($raioCurto->json('data'))->toHaveCount(1)
        ->and($raioCurto->json('data.0.id'))->toBe($saoPaulo->id);

    $raioAmplo = $this->getJson('/api/v1/doador/notificacoes?'.http_build_query(['cidade' => 'São Paulo', 'raio_km' => 25]))
        ->assertOk();
    expect(collect($raioAmplo->json('data'))->pluck('id')->all())
        ->toEqualCanonicalizing([$saoPaulo->id, $guarulhos->id]);

    $this->getJson('/api/v1/doador/notificacoes?cidade=Inexistente')->assertUnprocessable();
    $this->getJson('/api/v1/doador/notificacoes?raio_km=0')->assertUnprocessable();
});

test('tela de pedidos expoe filtros funcionais de localizacao distancia e tipo sanguineo', function () {
    doadorAutenticado();

    $this->get('/usuario/pedidos.html')
        ->assertOk()
        ->assertSee('id="localizacao"', false)
        ->assertSee('id="distanceFilter"', false)
        ->assertSee('id="bloodFilter"', false)
        ->assertSee('<option value="São Paulo">São Paulo</option>', false)
        ->assertSee('<option value="O+">O+</option>', false)
        ->assertSee('<option value="25">Até 25 km</option>', false);
});

test('notificacao devolve somente chaves permitidas nos dados', function () {
    $doador = doadorAutenticado();
    $notificacao = Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'dados' => [
            'tipo_sanguineo' => 'O+',
            'instituicao' => 'Hemocentro Central',
            'motivo' => 'Paciente em tratamento',
            'urgencia' => 'urgente',
            'meta_doadores' => 15,
            'doadores_atuais' => 8,
            'cidade' => 'Sao Paulo',
            'uf' => 'SP',
            'cpf' => '000.000.000-00',
            'segredo' => 'nao devolver',
        ],
    ]);

    $dados = $this->getJson("/api/v1/doador/notificacoes/{$notificacao->id}")
        ->assertOk()
        ->json('data.dados');

    expect(array_key_exists('cpf', $dados))->toBeFalse()
        ->and(array_key_exists('segredo', $dados))->toBeFalse()
        ->and($dados['tipo_sanguineo'] ?? null)->toBe('O+')
        ->and($dados['meta_doadores'] ?? null)->toBe(15);
});

test('servico de notificacoes cria somente dados permitidos e valida o tipo', function () {
    $doador = doadorAutenticado();
    $servico = app(NotificacaoService::class);

    $notificacao = $servico->criarParaDoador($doador, 'pedido_doacao', 'Pedido critico O+', 'Mensagem', [
        'tipo_sanguineo' => 'O+',
        'urgencia' => 'critico',
        'instituicao' => 'Hemocentro Central',
        'cpf' => '000.000.000-00',
    ]);

    expect($notificacao->doador_id)->toBe($doador->id)
        ->and(array_key_exists('cpf', $notificacao->dados))->toBeFalse()
        ->and($notificacao->dados['tipo_sanguineo'] ?? null)->toBe('O+');

    expect(fn () => $servico->criarParaDoador($doador, 'inexistente', 'Titulo', 'Mensagem'))
        ->toThrow(ValidationException::class);
});

test('servico notifica doadores compativeis respeitando as preferencias', function () {
    $comAlerta = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $semAlerta = Doador::factory()->create([
        'tipo_sanguineo' => 'O+',
        'preferencias' => [...config('hemoglovida.preferencias_padrao'), 'alertas_hemocentros' => false],
    ]);
    $semPreferencias = Doador::factory()->create(['tipo_sanguineo' => 'O+', 'preferencias' => null]);
    $incompativel = Doador::factory()->create(['tipo_sanguineo' => 'A+']);
    $semCampanha = Doador::factory()->create([
        'tipo_sanguineo' => 'O+',
        'preferencias' => [...config('hemoglovida.preferencias_padrao'), 'campanhas_urgentes' => false],
    ]);

    $servico = app(NotificacaoService::class);
    $criadas = $servico->criarParaCompativeis(
        'pedido_doacao',
        'Pedido O+',
        'Mensagem',
        ['tipo_sanguineo' => 'O+', 'urgencia' => 'critico'],
        'O+',
    );

    expect($criadas)->toBe(3)
        ->and(Notificacao::query()->whereIn('doador_id', [$comAlerta->id, $semPreferencias->id, $semCampanha->id])->count())->toBe(3)
        ->and(Notificacao::query()->where('doador_id', $semAlerta->id)->count())->toBe(0)
        ->and(Notificacao::query()->where('doador_id', $incompativel->id)->count())->toBe(0);

    $campanhas = $servico->criarParaCompativeis(
        'campanha',
        'Campanha O+',
        'Mensagem',
        ['tipo_sanguineo' => 'O+', 'instituicao' => 'Hemocentro Central'],
        'O+',
    );

    expect($campanhas)->toBe(3)
        ->and(Notificacao::query()->where('doador_id', $semCampanha->id)->where('tipo', 'campanha')->count())->toBe(0);
});

test('seeder demo cria doador e notificacoes sem duplicar', function () {
    $this->seed(DoadorDemoSeeder::class);
    $this->seed(DoadorDemoSeeder::class);

    $doador = Doador::query()->where('email_doador', 'doador.demo@hemoglovida.test')->firstOrFail();
    expect($doador->notificacoes()->count())->toBe(5)
        ->and($doador->notificacoes()->where('tipo', 'pedido_doacao')->count())->toBe(3)
        ->and($doador->notificacoes()->where('tipo', 'alerta_estoque')->count())->toBe(2);
});

test('seeder demo gera salva e exibe nova senha a cada execucao', function () {
    Artisan::call('db:seed', ['--class' => DoadorDemoSeeder::class, '--no-interaction' => true]);
    $primeiraSaida = Artisan::output();
    preg_match('/Senha do doador demonstrativo.*?: ([^\r\n]+)/', $primeiraSaida, $primeiraCorresp);

    expect($primeiraCorresp)->toHaveCount(2);

    $senhaInicial = $primeiraCorresp[1];
    $doador = Doador::query()->where('email_doador', 'doador.demo@hemoglovida.test')->firstOrFail();
    expect(Hash::check($senhaInicial, $doador->getAuthPassword()))->toBeTrue();

    Artisan::call('db:seed', ['--class' => DoadorDemoSeeder::class, '--no-interaction' => true]);
    $segundaSaida = Artisan::output();
    preg_match('/Senha do doador demonstrativo.*?: ([^\r\n]+)/', $segundaSaida, $segundaCorresp);

    expect($segundaCorresp)->toHaveCount(2)
        ->and($segundaCorresp[1])->not->toBe($senhaInicial);

    $doador->refresh();
    expect(Hash::check($segundaCorresp[1], $doador->getAuthPassword()))->toBeTrue();
});

test('servico expoe a verificacao de preferencia por tipo', function () {
    $comAlerta = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $semAlerta = Doador::factory()->create([
        'tipo_sanguineo' => 'O+',
        'preferencias' => [...config('hemoglovida.preferencias_padrao'), 'alertas_hemocentros' => false],
    ]);

    $servico = app(NotificacaoService::class);

    expect($servico->deveNotificarDoador($comAlerta, 'pedido_doacao'))->toBeTrue()
        ->and($servico->deveNotificarDoador($semAlerta, 'pedido_doacao'))->toBeFalse();
});

test('notificacoes vencidas nao aparecem na lista nem no contador', function () {
    $doador = doadorAutenticado();

    Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'lida_em' => null,
        'dados' => [
            'tipo_sanguineo' => 'O+',
            'urgencia' => 'critico',
            'cidade' => 'São Paulo',
            'uf' => 'SP',
            'expira_em' => now()->subDay()->toIso8601String(),
        ],
    ]);

    $valida = Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'lida_em' => null,
        'dados' => [
            'tipo_sanguineo' => 'O+',
            'urgencia' => 'urgente',
            'cidade' => 'São Paulo',
            'uf' => 'SP',
            'expira_em' => now()->addDay()->toIso8601String(),
        ],
    ]);

    $resposta = $this->getJson('/api/v1/doador/notificacoes?tipo=pedido_doacao')->assertOk();

    expect($resposta->json('data'))->toHaveCount(1)
        ->and($resposta->json('data.0.id'))->toBe($valida->id);

    $this->getJson('/api/v1/doador/notificacoes/nao-lidas/count')
        ->assertOk()
        ->assertJsonPath('data.nao_lidas', 1);
});

test('pedido removido pelo doador fica oculto e nao ressuscita na sincronizacao', function () {
    $doador = doadorAutenticado(['tipo_sanguineo' => 'O+']);
    $centro = Hemocentro::factory()->create();
    $servico = app(AlertasParaDoadoresService::class);
    $eventoId = DB::table('evento')->insertGetId([
        'cnes_hem' => $centro->cnes_hem,
        'tipo_evento' => 'Alerta',
        'titulo_evento' => 'Alerta O+',
        'desc_evento' => 'Precisamos de O+.',
        'data_hora_evento' => '2026-11-27 03:00:00',
        'local_evento' => 'Hemocentro Central',
        'tipos_sanguineos' => json_encode(['O+']),
        'urgencia' => 'Alta',
        'status_evento' => 'publicado',
        'cidade' => 'São Paulo',
        'uf' => 'SP',
        'raio_km' => 25,
    ], 'id_evento');

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1);

    $notificacao = Notificacao::query()->sole();
    $this->deleteJson('/api/v1/doador/notificacoes/'.$notificacao->id)->assertOk();

    $removida = Notificacao::query()->findOrFail($notificacao->id);
    expect($removida->dados['removido_pelo_doador'])->toBeTrue();

    $this->getJson('/api/v1/doador/notificacoes?tipo=pedido_doacao')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1)
        ->and(Notificacao::query()->count())->toBe(1)
        ->and(Notificacao::query()->findOrFail($notificacao->id)->dados['removido_pelo_doador'])->toBeTrue();
});

test('alerta publicado aparece filtrado na api do doador', function () {
    $doador = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $centro = Hemocentro::factory()->create();

    $this->actingAs($centro, 'hemocentro')
        ->post(route('gestao.hemocentro.eventos.store', ['categoria' => 'alerta']), [
            'titulo' => 'Alerta O+ em SP',
            'local' => 'Hemocentro Central',
            'mensagem' => 'Precisamos de O+.',
            'inicio' => now()->toDateString(),
            'expiracao' => now()->addDay()->toDateString(),
            'tipos' => ['O+'],
            'urgencia' => 'Crítica',
            'publico' => 'Todos os doadores',
            'status' => 'publicado',
            'cidade' => 'São Paulo',
            'raio_km' => 25,
        ])
        ->assertSessionHasNoErrors();

    Auth::guard('doador')->login($doador);
    session()->put('doador_senha_carimbo', $doador->getAuthPassword());

    $consulta = http_build_query([
        'tipo' => 'pedido_doacao',
        'cidade' => 'São Paulo',
        'tipo_sanguineo' => 'O+',
        'raio_km' => 25,
    ]);

    $resposta = $this->getJson('/api/v1/doador/notificacoes?'.$consulta)->assertOk();

    expect($resposta->json('data'))->toHaveCount(1)
        ->and($resposta->json('data.0.titulo'))->toBe('Alerta O+ em SP')
        ->and($resposta->json('data.0.dados.cidade'))->toBe('São Paulo')
        ->and($resposta->json('data.0.dados.uf'))->toBe('SP');

    $this->getJson('/api/v1/doador/notificacoes?'.http_build_query([
        'tipo' => 'pedido_doacao',
        'cidade' => 'Campinas',
    ]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
