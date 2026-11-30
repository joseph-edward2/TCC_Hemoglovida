<?php

use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

test('mostra os pedidos, as etapas e os totais do hemocentro nas duas formas de acesso', function (string $guard) {
    $this->travelTo(Carbon::parse('2026-11-25 02:59:59', 'UTC'));
    $hemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->create(['cnes_hem' => $hemocentro->cnes_hem, 'nome_fun' => 'Técnico <Local>']);
    $externo = Funcionario::factory()->create(['nome_fun' => 'Técnico externo']);
    $critico = jonesCriarPedidoHospitalar($funcionario, [
        'status_ped' => 'em_separacao', 'urgencia_ped' => 'critica', 'tipo_sanguineo_ped' => 'O-',
        'quant_ped' => 3, 'paciente_setor_ped' => 'Setor <UTI>', 'desc_ped' => 'Descrição <reservada>',
        'url_requisicao_transfusao_ped' => 'https://hospital.example.test/requisicoes/42.pdf',
        'data_hora_ped' => '2026-11-25 00:15:00',
    ]);
    $pendente = jonesCriarPedidoHospitalar($funcionario, [
        'desc_ped' => 'Descrição antiga', 'cod_reg_fun' => $externo->cod_reg_fun,
        'url_requisicao_transfusao_ped' => 'data:text/plain,anexo-invalido',
    ]);
    $entregue = jonesCriarPedidoHospitalar($funcionario, [
        'status_ped' => 'entregue', 'urgencia_ped' => 'critica', 'data_hora_ped' => '2026-11-20 12:00:00',
        'data_hora_envio_ped' => '2026-11-24 03:00:00', 'url_requisicao_transfusao_ped' => '/storage/requisicoes/local.pdf',
    ]);
    jonesCriarPedidoHospitalar($funcionario, ['status_ped' => 'enviado', 'urgencia_ped' => 'critica', 'data_hora_envio_ped' => '2026-11-24 02:59:59']);
    jonesCriarPedidoHospitalar($funcionario, ['status_ped' => 'enviado', 'data_hora_envio_ped' => '2026-11-25 02:59:59']);
    jonesCriarPedidoHospitalar($funcionario, ['status_ped' => 'enviado', 'data_hora_envio_ped' => '2026-11-25 03:00:00']);
    jonesCriarPedidoHospitalar($funcionario, ['status_ped' => 'enviado']);
    jonesCriarPedidoHospitalar($externo, ['desc_ped' => 'Pedido externo', 'urgencia_ped' => 'critica']);

    $resposta = $this->actingAs($guard === 'hemocentro' ? $hemocentro : $funcionario, $guard)
        ->get(route('gestao.hemocentro.pedidos'))
        ->assertOk()
        ->assertSee(['id="statPending">1<', 'id="statSeparating">1<', 'id="statCritical">2<', 'id="statSentToday">2<'], false)
        ->assertSeeText(['3 bolsas', '24/11/2026 21:15', '1 bolsa', 'Não informado', 'Descrição antiga'])
        ->assertSee(['Hospital <Municipal>', 'Setor <UTI>', 'Descrição <reservada>', 'Técnico <Local>'])
        ->assertDontSee(['Setor <UTI>', 'Descrição <reservada>', 'Técnico externo', 'Pedido externo', 'data:text/plain'], false);

    $pagina = HTMLDocument::createFromString($resposta->getContent(), LIBXML_NOERROR);
    expect($pagina->querySelector("#criticalList #pedido-{$critico} [aria-current=step]")->textContent)->toContain('Em Separação');
    $botao = $pagina->querySelector("#detalhes-{$critico} > footer:last-child a");
    expect($botao->textContent)->toBe('Ver requisição');
    expect($botao->getAttribute('href'))->toBe('https://hospital.example.test/requisicoes/42.pdf');
    expect($pagina->querySelector("#detalhes-{$pendente} > footer:last-child button[disabled]")->textContent)->toBe('Ver requisição');
    expect($pagina->querySelector("#recentList #detalhes-{$entregue} a")->getAttribute('href'))->toBe(url('/storage/requisicoes/local.pdf'));
    expect($pagina->querySelector("#recentList #detalhes-{$pendente}")->textContent)->toContain('Não informado');
})->with(['hemocentro', 'funcionario']);

test('abre a requisição privada em outra aba pelo botão nos detalhes do pedido', function (string $arquivo) {
    Storage::fake('local');
    $pdf = "%PDF-1.4\n%%EOF";
    Storage::disk('local')->put($arquivo, $pdf);
    $funcionario = Funcionario::factory()->create();
    $pedido = jonesCriarPedidoHospitalar($funcionario, ['url_requisicao_transfusao_ped' => $arquivo]);
    $url = route('gestao.hemocentro.pedidos.requisicao', $pedido);

    $pagina = $this->actingAs($funcionario, 'funcionario')->get(route('gestao.hemocentro.pedidos'))->assertOk();
    $modal = HTMLDocument::createFromString($pagina->getContent(), LIBXML_NOERROR)->querySelector("#detalhes-{$pedido}");
    expect($modal->querySelector('iframe, embed, object'))->toBeNull();
    $botao = $modal->querySelector('a');
    expect($botao->textContent)->toBe('Ver requisição');
    expect($botao->getAttribute('target'))->toBe('_blank');
    expect($botao->getAttribute('href'))->toBe($url);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', "inline; filename=requisicao-{$pedido}.pdf")->assertStreamedContent($pdf);

    $this->actingAs(Funcionario::factory()->create(), 'funcionario')->get($url)->assertNotFound();
})->with(['requisicoes/00000000000001/9105.pdf', 'requisicoes-pedido/assinado.pdf', 'requisicoes/pedido-anterior.pdf']);

test('combina os três filtros e carrega a próxima página da lista na ordem dos protocolos', function (string $urgencia, string $lista) {
    $funcionario = Funcionario::factory()->create();
    $dados = ['urgencia_ped' => $urgencia, 'tipo_sanguineo_ped' => 'AB+'];
    foreach (range(1, 6) as $numero) {
        jonesCriarPedidoHospitalar($funcionario, ['desc_ped' => "Correspondente {$numero}"] + $dados);
    }
    jonesCriarPedidoHospitalar($funcionario, ['desc_ped' => 'Outro tipo', 'tipo_sanguineo_ped' => 'O-'] + $dados);
    jonesCriarPedidoHospitalar($funcionario, ['desc_ped' => 'Outra urgência', 'urgencia_ped' => 'urgente'] + $dados);
    jonesCriarPedidoHospitalar($funcionario, ['desc_ped' => 'Outro status', 'status_ped' => 'entregue'] + $dados);
    $filtros = ['status' => 'pendente', 'tipo_sanguineo' => 'AB+', 'urgencia' => $urgencia];

    $resposta = $this->actingAs($funcionario, 'funcionario')->get(route('gestao.hemocentro.pedidos', $filtros))
        ->assertOk()
        ->assertSeeTextInOrder(['Correspondente 6', 'Correspondente 5', 'Correspondente 4', 'Correspondente 3', 'Correspondente 2'])
        ->assertDontSeeText(['Correspondente 1', 'Outro tipo', 'Outra urgência', 'Outro status'])
        ->assertSee('id="statPending">8<', false);
    $pagina = HTMLDocument::createFromString($resposta->getContent(), LIBXML_NOERROR);
    $proxima = $pagina->querySelector("a[data-lista={$lista}]")->getAttribute('href');

    $this->get($proxima)->assertOk()->assertSeeText('Correspondente 1')
        ->assertDontSeeText(['Correspondente 2', 'Outro tipo', 'Outra urgência', 'Outro status'])
        ->assertDontSee('data-lista="'.$lista.'"', false);
})->with(['críticos' => ['critica', 'criticalList'], 'recentes' => ['rotina', 'recentList']]);

test('registra quem aceitou e conta o envio uma vez mesmo ao repetir a ação depois da meia-noite', function () {
    $this->travelTo(Carbon::parse('2026-11-25 02:59:00', 'UTC'));
    $responsavel = Funcionario::factory()->create();
    $tecnico = Funcionario::factory()->create(['cnes_hem' => $responsavel->cnes_hem]);
    $pedido = jonesCriarPedidoHospitalar($responsavel, ['urgencia_ped' => 'critica', 'tipo_sanguineo_ped' => 'O-']);
    DB::table('bolsa_sangue')->insert(['isbt' => 'B-1', 'cnes_hem' => $tecnico->cnes_hem, 'quant_bolsa' => 2, 'tipo_bolsa' => 'O-', 'disponibilidade_bolsa' => 'Disponível', 'data_venc_bolsa' => '2026-12-31']);
    $acao = route('gestao.hemocentro.pedidos.status', $pedido);
    $pagina = route('gestao.hemocentro.pedidos', ['urgencia' => 'critica']);

    $this->actingAs($tecnico, 'funcionario')->get(route('gestao.hemocentro.pedidos.bolsas', $pedido))->assertOk()->assertSeeText('ISBT B-1');
    $this->from($pagina)->patch($acao, ['status' => 'em_separacao', 'bolsas' => ['B-1' => 1]])
        ->assertRedirect($pagina)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('pedido_bolsa', ['id_ped' => $pedido, 'isbt' => 'B-1', 'quantidade' => 1]);
    $this->assertDatabaseHas('bolsa_sangue', ['isbt' => 'B-1', 'quant_bolsa' => 1, 'disponibilidade_bolsa' => 'disponivel']);
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'em_separacao', 'cod_reg_fun' => $tecnico->cod_reg_fun, 'data_hora_envio_ped' => null]);

    $this->patch($acao, ['status' => 'enviado'])->assertRedirect($pagina)->assertSessionHasNoErrors();
    $this->get($pagina)->assertOk()->assertSeeText('24/11/2026 23:59')->assertSee('id="statSentToday">1<', false);

    $this->travel(2)->minutes();
    $this->patch($acao, ['status' => 'enviado'])->assertRedirect($pagina)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'enviado', 'data_hora_envio_ped' => '2026-11-25 02:59:00']);
    $this->get($pagina)->assertOk()->assertSee('id="statSentToday">0<', false);
});

test('mantém o técnico do pedido quando a conta do hemocentro aceita a separação', function () {
    $hemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->create(['cnes_hem' => $hemocentro->cnes_hem]);
    $pedido = jonesCriarPedidoHospitalar($funcionario, ['tipo_sanguineo_ped' => 'A+']);
    DB::table('bolsa_sangue')->insert(['isbt' => 'A-1', 'cnes_hem' => $hemocentro->cnes_hem, 'quant_bolsa' => 1, 'tipo_bolsa' => 'A+', 'disponibilidade_bolsa' => 'disponivel', 'data_venc_bolsa' => '2026-12-31']);

    $this->actingAs($hemocentro, 'hemocentro')->patch(route('gestao.hemocentro.pedidos.status', $pedido), ['status' => 'em_separacao', 'bolsas' => ['A-1' => 1]])
        ->assertRedirectToRoute('gestao.hemocentro.pedidos')->assertSessionHasNoErrors();
    $this->assertDatabaseHas('bolsa_sangue', ['isbt' => 'A-1', 'quant_bolsa' => 0, 'disponibilidade_bolsa' => 'reservado']);
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'em_separacao', 'cod_reg_fun' => $funcionario->cod_reg_fun]);
});

test('filtra o estoque do hemocentro e desfaz toda a reserva se uma bolsa ficar indisponível', function () {
    $funcionario = Funcionario::factory()->create();
    $externo = Funcionario::factory()->create();
    $pedido = jonesCriarPedidoHospitalar($funcionario, ['tipo_sanguineo_ped' => 'O-', 'quant_ped' => 2]);
    $base = ['tipo_bolsa' => 'O-', 'cnes_hem' => $funcionario->cnes_hem, 'quant_bolsa' => 1, 'disponibilidade_bolsa' => 'disponivel', 'data_venc_bolsa' => '2026-12-31'];
    foreach ([
        'B1' => [], 'B2' => [], 'EXTERNA' => ['cnes_hem' => $externo->cnes_hem],
        'VENCIDA' => ['data_venc_bolsa' => '2000-01-01'], 'OUTRO-TIPO' => ['tipo_bolsa' => 'O+'],
        'SEM-SALDO' => ['quant_bolsa' => 0], 'ANALISE' => ['disponibilidade_bolsa' => 'em_analise'],
    ] as $isbt => $dados) {
        DB::table('bolsa_sangue')->insert(['isbt' => $isbt] + $dados + $base);
    }
    $this->actingAs($externo, 'funcionario')->get(route('gestao.hemocentro.pedidos.bolsas', $pedido))->assertNotFound();
    $this->actingAs($funcionario, 'funcionario')->get(route('gestao.hemocentro.pedidos.bolsas', $pedido))
        ->assertOk()->assertSeeText(['ISBT B1', 'ISBT B2'])->assertDontSeeText(['EXTERNA', 'VENCIDA', 'OUTRO-TIPO', 'SEM-SALDO', 'ANALISE']);
    DB::table('bolsa_sangue')->where('isbt', 'B2')->update(['disponibilidade_bolsa' => 'reservado']);
    $this->patch(route('gestao.hemocentro.pedidos.status', $pedido), ['status' => 'em_separacao', 'bolsas' => ['B1' => 1, 'B2' => 1]])
        ->assertSessionHasErrors('bolsas');
    $this->assertDatabaseEmpty('pedido_bolsa');
    $this->assertDatabaseHas('bolsa_sangue', ['isbt' => 'B1', 'quant_bolsa' => 1]);
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'pendente']);
});

test('preserva o pedido recusado no histórico e o retira da fila crítica', function () {
    $funcionario = Funcionario::factory()->create();
    $pedido = jonesCriarPedidoHospitalar($funcionario, ['urgencia_ped' => 'critica', 'desc_ped' => 'Pedido para recusar']);

    $this->actingAs($funcionario, 'funcionario')->from(route('gestao.hemocentro.pedidos'))
        ->patch(route('gestao.hemocentro.pedidos.status', $pedido), ['status' => 'recusado', 'motivo' => '   '])
        ->assertSessionHasErrors('motivo');
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'pendente']);
    $this->assertDatabaseEmpty('mensagem_recusa_pedido');

    $this->get(route('gestao.hemocentro.pedidos'))->assertOk()->assertSeeText(['Motivo da recusa', 'Enviar', 'Cancelar']);
    $this->patch(route('gestao.hemocentro.pedidos.status', $pedido), ['status' => 'recusado', 'motivo' => 'Estoque insuficiente.', 'cnpj_hosp' => '99999999999999'])
        ->assertRedirectToRoute('gestao.hemocentro.pedidos')->assertSessionHasNoErrors();
    $this->patch(route('gestao.hemocentro.pedidos.status', $pedido), ['status' => 'recusado', 'motivo' => 'Outro motivo.'])
        ->assertRedirectToRoute('gestao.hemocentro.pedidos');
    $this->assertDatabaseCount('mensagem_recusa_pedido', 1);
    $this->assertDatabaseHas('mensagem_recusa_pedido', ['id_ped' => $pedido, 'cnpj_hosp' => '00000000000001', 'motivo' => 'Estoque insuficiente.']);
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'recusado', 'data_hora_envio_ped' => null]);
    $this->get(route('gestao.hemocentro.pedidos', ['status' => 'recusado']))->assertOk()
        ->assertSeeTextInOrder(['Nenhum pedido crítico encontrado.', 'Pedidos Recentes', 'Pedido para recusar'])
        ->assertSee(['id="statPending">0<', 'id="statCritical">0<'], false)
        ->assertDontSeeText('Aceitar e Separar');
});

test('preserva o status quando o pedido já não está na etapa que permite a ação', function (string $atual, string $destino) {
    $funcionario = Funcionario::factory()->create();
    $pedido = jonesCriarPedidoHospitalar($funcionario, ['status_ped' => $atual]);

    $this->actingAs($funcionario, 'funcionario')->patch(route('gestao.hemocentro.pedidos.status', $pedido), ['status' => $destino])
        ->assertRedirectToRoute('gestao.hemocentro.pedidos')->assertSessionHasErrors(['pedido' => 'O status atual do pedido não permite esta ação.']);
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => $atual, 'data_hora_envio_ped' => null]);
})->with([
    'enviar antes de separar' => ['pendente', 'enviado'],
    'recusar após o aceite' => ['em_separacao', 'recusado'],
    'reabrir após a recusa' => ['recusado', 'em_separacao'],
    'reenviar após a entrega' => ['entregue', 'enviado'],
]);

test('retorna 404 ao tentar alterar um pedido de outro hemocentro', function () {
    $funcionario = Funcionario::factory()->create();
    $externo = Funcionario::factory()->create();
    $pedido = jonesCriarPedidoHospitalar($externo);

    $this->actingAs($funcionario, 'funcionario')->patch(route('gestao.hemocentro.pedidos.status', $pedido), [
        'status' => 'recusado', 'cnes_hem' => $externo->cnes_hem,
    ])->assertNotFound();
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'pendente']);
});

test('rejeita uma ação de status desconhecida', function () {
    $funcionario = Funcionario::factory()->create();
    $pedido = jonesCriarPedidoHospitalar($funcionario);

    $this->actingAs($funcionario, 'funcionario')->from(route('gestao.hemocentro.pedidos'))
        ->patch(route('gestao.hemocentro.pedidos.status', $pedido), ['status' => 'invalido'])
        ->assertSessionHasErrors(['status' => 'Selecione uma ação válida para o pedido.']);
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido, 'status_ped' => 'pendente']);
});

test('exige login para consultar e alterar os pedidos', function () {
    $this->get(route('gestao.hemocentro.pedidos'))->assertRedirectToRoute('gestao.hemocentro.login');
    $this->patch(route('gestao.hemocentro.pedidos.status', 1), ['status' => 'recusado'])->assertRedirectToRoute('gestao.hemocentro.login');
});

test('a separação não oferece bolsas que já pertencem a um hospital', function () {
    $responsavel = Funcionario::factory()->create();
    $pedido = jonesCriarPedidoHospitalar($responsavel, ['tipo_sanguineo_ped' => 'O-']);
    $bag = [
        'cnes_hem' => $responsavel->cnes_hem,
        'tipo_bolsa' => 'O-',
        'disponibilidade_bolsa' => 'disponivel',
        'data_venc_bolsa' => '2026-12-31',
        'quant_bolsa' => 2,
        'cnpj_hosp' => null,
    ];

    DB::table('bolsa_sangue')->insert([
        ['isbt' => 'NO-HEMOCENTRO'] + $bag,
        array_merge($bag, ['isbt' => 'NO-HOSPITAL', 'cnpj_hosp' => '00000000000001']),
    ]);

    $this->actingAs($responsavel, 'funcionario')
        ->get(route('gestao.hemocentro.pedidos.bolsas', $pedido))
        ->assertOk()
        ->assertSeeText('ISBT NO-HEMOCENTRO')
        ->assertDontSeeText('NO-HOSPITAL');

    $this->patch(route('gestao.hemocentro.pedidos.status', $pedido), [
        'status' => 'em_separacao',
        'bolsas' => ['NO-HOSPITAL' => 1],
    ])->assertSessionHasErrors('bolsas');
});

function jonesCriarPedidoHospitalar(Funcionario $funcionario, array $dados = []): int
{
    $cnpj = '00000000000001';
    DB::table('hospital')->insertOrIgnore([
        'cnpj_hosp' => $cnpj, 'cnes_hosp' => '0000001', 'nome_hosp' => 'Hospital <Municipal>',
        'contato_hosp' => '11900000000', 'endereco_hosp' => 'Rua de teste', 'senha_hosp' => 'hash-de-teste',
    ]);

    return DB::table('pedido')->insertGetId($dados + [
        'cnpj_hosp' => $cnpj, 'cnes_hem' => $funcionario->cnes_hem, 'cod_reg_fun' => $funcionario->cod_reg_fun,
        'desc_ped' => 'Pedido de teste', 'quant_ped' => 1, 'data_hora_ped' => '2026-11-24 12:00:00',
    ], 'id_ped');
}
