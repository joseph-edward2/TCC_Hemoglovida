<?php

use App\Models\Agendamento;
use App\Models\Evento;
use App\Models\Hemocentro;
use App\Models\Notificacao;
use App\Services\HistoricoDoacoes;
use App\Services\QrAcessoDoador;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dashboard devolve contrato resumido sem dados de agendamento expostos', function () {
    $doador = doadorAutenticado([
        'sexo_doador' => 'M',
        'nome_doador' => 'Maria Teste',
        'tipo_sanguineo' => 'O+',
    ]);
    $coleta = CarbonImmutable::now()->subDays(10);
    $hemocentroUm = Hemocentro::factory()->create(['nome' => 'Hemocentro Um']);
    $hemocentroDois = Hemocentro::factory()->create(['nome' => 'Hemocentro Dois']);
    $eventoTardio = Evento::factory()->for($hemocentroUm, 'hemocentro')->create([
        'tipo' => 'Campanha Tardia',
        'data_hora' => CarbonImmutable::now()->addDays(5),
    ]);
    $eventoProximo = Evento::factory()->for($hemocentroDois, 'hemocentro')->create([
        'tipo' => 'Campanha Proxima',
        'data_hora' => CarbonImmutable::now()->addDays(2),
    ]);

    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroUm->id,
        'evento_id' => $eventoTardio->id,
        'data_hora_coleta' => $coleta,
        'status' => 'realizado',
        'volume_ml_doacao' => 450,
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroDois->id,
        'evento_id' => $eventoProximo->id,
        'data_hora_coleta' => $coleta->subDays(30),
        'status' => 'realizado',
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroUm->id,
        'evento_id' => $eventoTardio->id,
        'data_hora_coleta' => $coleta,
        'status' => config('hemoglovida.status_cancelado'),
    ]);
    $proximo = Agendamento::factory()->for($eventoProximo, 'evento')->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroDois->id,
        'evento_id' => $eventoProximo->id,
        'data_hora_agendamento' => CarbonImmutable::now()->addDay(),
        'status' => config('hemoglovida.status_agendado'),
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroUm->id,
        'evento_id' => $eventoTardio->id,
        'data_hora_agendamento' => CarbonImmutable::now()->addDays(3),
        'status' => config('hemoglovida.status_cancelado'),
    ]);
    Agendamento::factory()->create([
        'hemocentro_id' => $hemocentroUm->id,
        'evento_id' => $eventoTardio->id,
        'data_hora_coleta' => $coleta,
        'status' => 'realizado',
    ]);

    Notificacao::factory()->for($doador)->create([
        'tipo' => 'alerta_estoque',
        'titulo' => 'Estoque critico O+',
        'dados' => ['urgencia' => 'critico'],
        'lida_em' => null,
    ]);
    Notificacao::factory()->for($doador)->create([
        'tipo' => 'alerta_estoque',
        'titulo' => 'Estoque critico A+',
        'dados' => ['urgencia' => 'critico'],
        'lida_em' => now(),
    ]);
    Notificacao::factory()->for($doador)->create([
        'tipo' => 'sistema',
        'titulo' => 'Aviso',
        'lida_em' => null,
    ]);

    $resposta = $this->getJson('/api/v1/doador/dashboard')->assertOk();
    $data = $resposta->json('data');

    expect(array_keys($data))->toBe([
        'doador',
        'doacoes',
        'proximo_agendamento',
        'hemocentros_visitados',
        'campanhas_proximas',
        'alertas_criticos',
        'notificacoes_nao_lidas',
    ])
        ->and(array_keys($data['doador']))->toBe(['nome_doador', 'tem_foto', 'tipo_sanguineo'])
        ->and($data['doador']['tem_foto'])->toBeFalse()
        ->and(array_keys($data['doacoes']))->toBe([
            'total',
            'vidas_impactadas',
            'hemocentros_visitados',
            'ultima_doacao_em',
            'dias_desde_ultima',
            'pode_doar',
            'proxima_data_elegivel',
        ])
        ->and($data['doacoes']['total'])->toBe(2)
        ->and($data['doacoes']['vidas_impactadas'])->toBe(8)
        ->and($data['doacoes']['hemocentros_visitados'])->toBe(2)
        ->and($data['doacoes']['dias_desde_ultima'])->toBe(10)
        ->and($data['doacoes']['pode_doar'])->toBeFalse()
        ->and($data['doacoes']['proxima_data_elegivel'])->toBe($coleta->addDays(60)->toDateString())
        ->and($data['proximo_agendamento']['id'])->toBe($proximo->id)
        ->and($data['proximo_agendamento']['protocolo'])->toBe('DV'.str_pad((string) $proximo->id, 4, '0', STR_PAD_LEFT))
        ->and($data['proximo_agendamento']['hemocentro'])->toBe('Hemocentro Dois')
        ->and($data['proximo_agendamento']['hemocentro_nome'])->toBe('Hemocentro Dois')
        ->and($data['hemocentros_visitados'])->toHaveCount(2)
        ->and($data['hemocentros_visitados'][0]['nome'])->toBe('Hemocentro Um')
        ->and($data['campanhas_proximas'])->toHaveCount(2)
        ->and($data['campanhas_proximas'][0]['tipo'])->toBe('Campanha Proxima')
        ->and($data['alertas_criticos'])->toHaveCount(2)
        ->and(array_keys($data['alertas_criticos'][0]))->toBe(['id', 'tipo', 'titulo', 'mensagem', 'dados', 'criado_em'])
        ->and($data['alertas_criticos'][0]['tipo'])->toBe('alerta_estoque')
        ->and($data['alertas_criticos'][0]['dados'])->toBe(['urgencia' => 'critico'])
        ->and($data['notificacoes_nao_lidas'])->toBe(2)
        ->and($resposta->getContent())->not->toContain($doador->cpf_doador)
        ->and(array_key_exists('serie_mensal', $data))->toBeFalse()
        ->and(array_key_exists('campanhas_urgentes', $data))->toBeFalse()
        ->and(array_key_exists('pedidos_ativos', $data))->toBeFalse();
});

test('historico de doacoes compartilha total, ultima coleta e hemocentros visitados', function () {
    $agora = CarbonImmutable::now();
    $doador = doadorAutenticado(['sexo_doador' => 'M']);
    $hemocentroUm = Hemocentro::factory()->create(['nome' => 'Hemocentro Um']);
    $hemocentroDois = Hemocentro::factory()->create(['nome' => 'Hemocentro Dois']);
    $coleta = $agora->subDays(10);

    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroUm->id,
        'data_hora_coleta' => $coleta,
        'status' => 'realizado',
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroDois->id,
        'data_hora_coleta' => $coleta->subDays(30),
        'status' => 'realizado',
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentroUm->id,
        'data_hora_coleta' => $coleta,
        'status' => config('hemoglovida.status_cancelado'),
    ]);

    $historico = new HistoricoDoacoes($doador, $agora);
    $resumo = $historico->resumo();

    expect(array_keys($resumo))->toBe([
        'total',
        'vidas_impactadas',
        'hemocentros_visitados',
        'ultima_doacao_em',
        'dias_desde_ultima',
        'pode_doar',
        'proxima_data_elegivel',
    ])
        ->and($historico->totalColetas())->toBe(2)
        ->and($historico->diasDesdeUltima())->toBe(10)
        ->and($resumo['total'])->toBe(2)
        ->and($resumo['vidas_impactadas'])->toBe(8)
        ->and($resumo['dias_desde_ultima'])->toBe(10)
        ->and($historico->hemocentrosVisitados())->toHaveCount(2)
        ->and($historico->hemocentrosVisitados()[0]['nome'])->toBe('Hemocentro Um');
});

test('historico sem coletas devolve resumo vazio e elegivel', function () {
    $doador = doadorAutenticado(['sexo_doador' => 'M']);
    $historico = new HistoricoDoacoes($doador, CarbonImmutable::parse('2026-11-25 08:00:00'));

    $resumo = $historico->resumo();

    expect($historico->totalColetas())->toBe(0)
        ->and($historico->ultimaColeta())->toBeNull()
        ->and($historico->diasDesdeUltima())->toBeNull()
        ->and($resumo['total'])->toBe(0)
        ->and($resumo['vidas_impactadas'])->toBe(0)
        ->and($resumo['hemocentros_visitados'])->toBe(0)
        ->and($resumo['ultima_doacao_em'])->toBeNull()
        ->and($resumo['dias_desde_ultima'])->toBeNull()
        ->and($resumo['pode_doar'])->toBeTrue()
        ->and($resumo['proxima_data_elegivel'])->toBeNull()
        ->and($historico->hemocentrosVisitados())->toBe([]);
});

test('historico conta dias corridos e elegibilidade pela data da coleta', function () {
    $agora = CarbonImmutable::parse('2026-11-25 08:00:00');
    $doador = doadorAutenticado(['sexo_doador' => 'M']);
    $hemocentro = Hemocentro::factory()->create(['nome' => 'Hemocentro Um']);

    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentro->id,
        'data_hora_coleta' => CarbonImmutable::parse('2026-09-26 23:30:00'),
        'status' => 'realizado',
    ]);

    $historico = new HistoricoDoacoes($doador, $agora);
    $resumo = $historico->resumo();

    expect($historico->diasDesdeUltima())->toBe(60)
        ->and($resumo['dias_desde_ultima'])->toBe(60)
        ->and($resumo['proxima_data_elegivel'])->toBe('2026-11-25')
        ->and($resumo['pode_doar'])->toBeTrue();
});

test('dashboard limita alertas criticos a estoque com dados permitidos', function () {
    $doador = doadorAutenticado();
    $critico = Notificacao::factory()->for($doador)->create([
        'tipo' => 'alerta_estoque',
        'titulo' => 'Estoque critico O+',
        'dados' => [
            'urgencia' => 'critico',
            'tipo_sanguineo' => 'O+',
            'instituicao' => 'Hemocentro Central',
            'segredo' => 'nao deve aparecer',
        ],
    ]);

    Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'dados' => ['urgencia' => 'critico'],
    ]);
    Notificacao::factory()->for($doador)->create([
        'tipo' => 'alerta_estoque',
        'dados' => ['urgencia' => 'urgente'],
    ]);
    Notificacao::factory()->create([
        'tipo' => 'alerta_estoque',
        'dados' => ['urgencia' => 'critico'],
    ]);

    $resposta = $this->getJson('/api/v1/doador/dashboard')->assertOk();
    $alertas = $resposta->json('data.alertas_criticos');

    expect($alertas)->toHaveCount(1)
        ->and($alertas[0]['id'])->toBe($critico->id)
        ->and($alertas[0]['tipo'])->toBe('alerta_estoque')
        ->and($alertas[0]['dados'])->toBe([
            'urgencia' => 'critico',
            'tipo_sanguineo' => 'O+',
            'instituicao' => 'Hemocentro Central',
        ])
        ->and($resposta->getContent())->not->toContain('nao deve aparecer');
});

test('caderneta lista e filtra apenas agendamentos do proprio cpf', function () {
    $doador = doadorAutenticado();

    $proprio = Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'status' => 'realizado',
        'data_hora_coleta' => CarbonImmutable::now()->subDays(5),
        'volume_ml_doacao' => 450,
    ]);
    Agendamento::factory()->create(['cpf_doador' => $doador->cpf_doador, 'status' => 'cancelado']);
    $alheio = Agendamento::factory()->create();

    $resposta = $this->getJson('/api/v1/doador/caderneta')->assertOk();
    expect($resposta->json('data'))->toHaveCount(2);
    expect($resposta->json('data.0.hemocentro.nome'))->not->toBeNull();

    $filtrada = $this->getJson('/api/v1/doador/caderneta?status=realizado')->assertOk();
    expect($filtrada->json('data'))->toHaveCount(1);
    expect($filtrada->json('data.0.id'))->toBe($proprio->id);

    $this->getJson('/api/v1/doador/caderneta?ate=2020-01-01&de=2021-01-01')->assertUnprocessable();
    $this->getJson("/api/v1/doador/caderneta/{$alheio->id}")->assertNotFound();
});

test('caderneta resumo traz rotulo de sexo e somente doacoes do proprio cpf', function () {
    $doador = doadorAutenticado([
        'nome_doador' => 'Ana Teste',
        'tipo_sanguineo' => 'O+',
        'sexo_doador' => 'F',
        'data_nasc_doador' => '1990-05-10',
    ]);

    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'data_hora_coleta' => CarbonImmutable::now()->subDays(5),
        'status' => 'realizado',
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'data_hora_coleta' => CarbonImmutable::now()->subDays(90),
        'status' => config('hemoglovida.status_cancelado'),
    ]);
    Agendamento::factory()->create([
        'data_hora_coleta' => CarbonImmutable::now()->subDay(),
        'status' => 'realizado',
    ]);

    $resposta = $this->getJson('/api/v1/doador/caderneta/resumo')->assertOk();
    $resumo = $resposta->json('data');

    expect(array_keys($resumo))->toBe([
        'nome_doador',
        'tem_foto',
        'tipo_sanguineo',
        'sexo_doador',
        'data_nasc_doador',
        'total_doacoes',
        'dias_desde_ultima',
    ])
        ->and($resumo['nome_doador'])->toBe('Ana Teste')
        ->and($resumo['tem_foto'])->toBeFalse()
        ->and($resumo['tipo_sanguineo'])->toBe('O+')
        ->and($resumo['sexo_doador'])->toBe('Feminino')
        ->and($resumo['data_nasc_doador'])->toBe('1990-05-10')
        ->and($resumo['total_doacoes'])->toBe(1)
        ->and($resumo['dias_desde_ultima'])->toBe(5)
        ->and($resposta->getContent())->not->toContain($doador->cpf_doador);
});

test('caderneta pode listar apenas doacoes realizadas', function () {
    $doador = doadorAutenticado();
    $realizada = Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'data_hora_coleta' => CarbonImmutable::now()->subDays(5),
        'status' => 'realizado',
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'status' => config('hemoglovida.status_agendado'),
    ]);
    Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'data_hora_coleta' => CarbonImmutable::now()->subDays(10),
        'status' => config('hemoglovida.status_cancelado'),
    ]);

    $filtrada = $this->getJson('/api/v1/doador/caderneta?apenas_doacoes=true')->assertOk();
    expect($filtrada->json('data'))->toHaveCount(1)
        ->and($filtrada->json('data.0.id'))->toBe($realizada->id);

    $todas = $this->getJson('/api/v1/doador/caderneta?apenas_doacoes=false')->assertOk();
    expect($todas->json('data'))->toHaveCount(3);

    $this->getJson('/api/v1/doador/caderneta?apenas_doacoes=talvez')->assertUnprocessable();
});

test('comprovante em pdf so pode ser baixado pelo dono', function () {
    $doador = doadorAutenticado();
    $agendamento = Agendamento::factory()->create(['cpf_doador' => $doador->cpf_doador]);
    $alheio = Agendamento::factory()->create();

    $resposta = $this->get("/api/v1/doador/caderneta/{$agendamento->id}/comprovante")->assertOk();
    expect($resposta->getContent())->toStartWith('%PDF-1.4');
    expect($resposta->headers->get('Content-Type'))->toBe('application/pdf');

    $this->get("/api/v1/doador/caderneta/{$alheio->id}/comprovante")->assertNotFound();
});

test('qr devolve token opaco sem dado pessoal e valido para o doador', function () {
    $doador = doadorAutenticado();

    $resposta = $this->getJson('/api/v1/doador/qr')->assertOk();
    $token = $resposta->json('data.token');

    expect($token)->toBeString()->toHaveLength(40)
        ->and($token)->not->toContain($doador->cpf_doador)
        ->and($token)->not->toContain(substr($doador->cpf_doador, 0, 6))
        ->and($resposta->json('data.validade_segundos'))->toBe(300)
        ->and($resposta->json('data.expira_em'))->toBeString()
        ->and(app(QrAcessoDoador::class)->validar($token)?->getKey())->toBe($doador->getKey());

    $this->postJson('/api/v1/doador/qr/validar', ['token' => $token])->assertNotFound();
});

test('qr expira apos o tempo de validade', function () {
    $doador = doadorAutenticado();
    $token = $this->getJson('/api/v1/doador/qr')->assertOk()->json('data.token');

    $this->travel(301)->seconds();

    expect(app(QrAcessoDoador::class)->validar($token))->toBeNull();
});

test('qr anterior e invalidado ao gerar novo token', function () {
    $doador = doadorAutenticado();
    $servico = app(QrAcessoDoador::class);
    $primeiro = $this->getJson('/api/v1/doador/qr')->assertOk()->json('data.token');
    $segundo = $this->getJson('/api/v1/doador/qr')->assertOk()->json('data.token');

    expect($segundo)->not->toBe($primeiro)
        ->and($servico->validar($primeiro))->toBeNull()
        ->and($servico->validar($segundo)?->getKey())->toBe($doador->getKey());
});

test('dashboard nao conta pedidos vencidos como nao lidos', function () {
    $doador = doadorAutenticado();

    Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'lida_em' => null,
        'dados' => ['expira_em' => now()->subDay()->toIso8601String()],
    ]);
    Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'lida_em' => null,
        'dados' => ['expira_em' => now()->addDay()->toIso8601String()],
    ]);

    $resposta = $this->getJson('/api/v1/doador/dashboard')->assertOk();

    expect($resposta->json('data.notificacoes_nao_lidas'))->toBe(1);
});
