<?php

use App\Enums\CargoFuncionario;
use App\Enums\StatusPedido;
use App\Enums\UrgenciaPedido;
use App\Models\BolsaSangue;
use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use App\Models\Hospital;
use App\Models\Pedido;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow('2026-11-25 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function josePedidoDeTeste(Hospital $hospital, Hemocentro $hemocentro, array $atributos): Pedido
{
    return Pedido::factory()->noHospital($hospital)->create(array_merge([
        'cnes_hem' => $hemocentro->cnes_hem,
        'tipo_sanguineo_ped' => 'O-',
    ], $atributos));
}

test('o resumo conta pendentes, em separação, enviados e críticos do hospital', function () {
    $hospital = Hospital::factory()->create();
    $outroHospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create(['nome_hem' => 'Hemocentro Central']);

    foreach (range(1, 2) as $indice) {
        josePedidoDeTeste($hospital, $hemocentro, ['status_ped' => 'pendente']);
    }
    josePedidoDeTeste($hospital, $hemocentro, ['status_ped' => 'em_analise']);
    foreach (range(1, 3) as $indice) {
        josePedidoDeTeste($hospital, $hemocentro, ['status_ped' => 'em_separacao']);
    }
    josePedidoDeTeste($hospital, $hemocentro, ['status_ped' => 'enviado']);
    foreach (range(1, 3) as $indice) {
        josePedidoDeTeste($hospital, $hemocentro, [
            'status_ped' => 'entregue',
            'data_hora_entrega_ped' => now()->setTime(8 + $indice, 0),
        ]);
    }
    josePedidoDeTeste($hospital, $hemocentro, [
        'status_ped' => 'entregue',
        'data_hora_entrega_ped' => now()->subDay(),
    ]);
    foreach (range(1, 2) as $indice) {
        josePedidoDeTeste($hospital, $hemocentro, [
            'status_ped' => 'pendente',
            'urgencia_ped' => UrgenciaPedido::Critica->value,
        ]);
    }
    josePedidoDeTeste($hospital, $hemocentro, [
        'status_ped' => 'entregue',
        'urgencia_ped' => UrgenciaPedido::Critica->value,
        'data_hora_entrega_ped' => now()->subHour(),
    ]);
    josePedidoDeTeste($outroHospital, $hemocentro, ['status_ped' => 'pendente']);

    $resposta = $this->actingAs($hospital, 'hospital')
        ->withHeader('Accept', 'application/json')
        ->getJson(route('gestao.hospital.pedidos.resumo'))
        ->assertOk();

    expect($resposta->json('pendentes'))->toBe(5)
        ->and($resposta->json('em_separacao'))->toBe(3)
        ->and($resposta->json('enviados'))->toBe(1)
        ->and($resposta->json('criticos'))->toBe(2)
        ->and($resposta->json('recebidos_hoje'))->toBeNull();
});

test('a lista traz pedidos com chegada a confirmar primeiro e nunca de outro hospital', function () {
    $hospital = Hospital::factory()->create();
    $outroHospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create(['nome_hem' => 'Hemocentro Central']);
    $funcionario = $hospital->funcionarios()->create([
        'nome_fun' => 'Funcionário',
        'senha_fun' => 'senha',
        'tipo_fun' => CargoFuncionario::Administrativo->value,
    ]);

    $enviado = josePedidoDeTeste($hospital, $hemocentro, [
        'status_ped' => StatusPedido::Enviado->value,
        'data_hora_ped' => now()->subDays(5),
        'desc_ped' => 'Paciente / UTI',
        'quant_ped' => 2,
        'cod_reg_fun' => $funcionario->cod_reg_fun,
        'data_hora_envio_ped' => now()->subHours(2),
    ]);
    BolsaSangue::factory()->noHospital($hospital)->noHemocentro($hemocentro)->emTransito()->create([
        'id_ped' => $enviado->id_ped,
        'tipo_bolsa' => 'O-',
    ]);
    $recente = josePedidoDeTeste($hospital, $hemocentro, [
        'status_ped' => 'pendente',
        'data_hora_ped' => now()->subHour(),
        'desc_ped' => 'Paciente / Emergência',
    ]);
    josePedidoDeTeste($outroHospital, $hemocentro, [
        'status_ped' => StatusPedido::Enviado->value,
        'data_hora_ped' => now(),
    ]);

    $resposta = $this->actingAs($hospital, 'hospital')
        ->withHeader('Accept', 'application/json')
        ->getJson(route('gestao.hospital.pedidos.listar'))
        ->assertOk();

    expect($resposta->json('data.0.id_ped'))->toBe($enviado->id_ped)
        ->and($resposta->json('data.0.pode_confirmar_chegada'))->toBeTrue()
        ->and($resposta->json('data.0.bolsas_em_transito'))->toBe(1)
        ->and($resposta->json('data.0.etapa'))->toBe(4)
        ->and($resposta->json('data.0.hemocentro.rotulo'))->toBe('Hemocentro Central')
        ->and($resposta->json('data.1.id_ped'))->toBe($recente->id_ped)
        ->and($resposta->json('data.1.pode_confirmar_chegada'))->toBeFalse()
        ->and($resposta->json('meta.total'))->toBe(2);
});

test('a lista não faz uma consulta por pedido e limita a página a cinquenta itens', function () {
    $hospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();

    foreach (range(1, 6) as $indice) {
        josePedidoDeTeste($hospital, $hemocentro, ['data_hora_ped' => now()->subMinutes($indice)]);
    }

    DB::enableQueryLog();
    DB::flushQueryLog();

    $resposta = $this->actingAs($hospital, 'hospital')
        ->withHeader('Accept', 'application/json')
        ->getJson(route('gestao.hospital.pedidos.listar', ['por_pagina' => 100]))
        ->assertOk();

    $consultas = collect(DB::getQueryLog())->count();
    DB::disableQueryLog();

    expect($resposta->json('meta.per_page'))->toBe(50)
        ->and($consultas)->toBeLessThan(20);
});

test('bolsa em trânsito de outro hospital não habilita a confirmação', function () {
    $hospital = Hospital::factory()->create();
    $outroHospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();
    $pedido = josePedidoDeTeste($hospital, $hemocentro, ['status_ped' => 'enviado']);
    BolsaSangue::factory()->noHospital($outroHospital)->emTransito()->create([
        'id_ped' => $pedido->id_ped,
    ]);

    $this->actingAs($hospital, 'hospital')
        ->withHeader('Accept', 'application/json')
        ->getJson(route('gestao.hospital.pedidos.listar'))
        ->assertOk()
        ->assertJsonPath('data.0.pode_confirmar_chegada', false)
        ->assertJsonPath('data.0.bolsas_em_transito', 0);
});

test('a lista expõe o formato completo de um pedido', function () {
    $hospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create(['nome_hem' => 'Hemocentro Leste']);
    $pedido = josePedidoDeTeste($hospital, $hemocentro, [
        'desc_ped' => '[DEMO] Maria S. - UTI',
        'quant_ped' => 4,
        'urgencia_ped' => UrgenciaPedido::Urgente->value,
        'status_ped' => 'em_analise',
        'url_requisicao_transfusao_ped' => 'requisicoes/pdf.pdf',
    ]);
    BolsaSangue::factory()->noHospital($hospital)->create([
        'id_ped' => $pedido->id_ped,
        'data_hora_recebimento_bolsa' => now()->subHour(),
    ]);

    $resposta = $this->actingAs($hospital, 'hospital')
        ->withHeader('Accept', 'application/json')
        ->getJson(route('gestao.hospital.pedidos.listar'))
        ->assertOk();

    expect($resposta->json('data.0'))->toMatchArray([
        'id_ped' => $pedido->id_ped,
        'tipo_sanguineo_ped' => 'O-',
        'quant_ped' => 4,
        'urgencia_ped' => 'urgente',
        'urgencia_label' => 'Urgente',
        'status_ped' => 'em_analise',
        'status_label' => 'Em análise',
        'etapa' => 2,
        'desc_ped' => '[DEMO] Maria S. - UTI',
        'tem_requisicao' => true,
        'bolsas_recebidas' => 1,
    ]);
});

test('o envio do hemocentro cria bolsas em trânsito e permite confirmar a chegada no hospital', function () {
    $hemocentro = Hemocentro::factory()->create();
    $hospital = Hospital::factory()->create();
    $funcionario = Funcionario::factory()->create(['cnes_hem' => $hemocentro->cnes_hem]);
    $pedido = josePedidoDeTeste($hospital, $hemocentro, [
        'status_ped' => 'pendente',
        'quant_ped' => 2,
        'tipo_sanguineo_ped' => 'O-',
    ]);

    DB::table('bolsa_sangue')->insert([
        'isbt' => 'LOTE-1',
        'cnes_hem' => $hemocentro->cnes_hem,
        'quant_bolsa' => 3,
        'tipo_bolsa' => 'O-',
        'disponibilidade_bolsa' => 'disponivel',
        'data_venc_bolsa' => today()->addDays(30)->toDateString(),
        'data_hora_coleta' => now()->subDay()->toDateTimeString(),
    ]);

    $acao = route('gestao.hemocentro.pedidos.status', $pedido->id_ped);

    $this->actingAs($funcionario, 'funcionario')->patch($acao, [
        'status' => 'em_separacao',
        'bolsas' => ['LOTE-1' => 2],
    ])->assertSessionHasNoErrors();

    $this->actingAs($funcionario, 'funcionario')->patch($acao, ['status' => 'enviado'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('bolsa_sangue', [
        'isbt' => 'LOTE-1',
        'quant_bolsa' => 1,
        'disponibilidade_bolsa' => 'disponivel',
    ])->assertDatabaseHas('pedido_bolsa', [
        'id_ped' => $pedido->id_ped,
        'isbt' => 'LOTE-1',
        'quantidade' => 2,
    ])->assertDatabaseHas('bolsa_sangue', [
        'id_ped' => $pedido->id_ped,
        'cnpj_hosp' => $hospital->cnpj_hosp,
        'quant_bolsa' => 1,
        'disponibilidade_bolsa' => 'em_transito',
    ])->assertDatabaseCount('bolsa_sangue', 3);

    $this->actingAs($funcionario, 'funcionario')->patch($acao, ['status' => 'enviado'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('bolsa_sangue', 3);

    $resposta = $this->actingAs($hospital, 'hospital')
        ->withHeader('Accept', 'application/json')
        ->getJson(route('gestao.hospital.pedidos.listar'))
        ->assertOk();

    expect($resposta->json('data.0.id_ped'))->toBe($pedido->id_ped)
        ->and($resposta->json('data.0.pode_confirmar_chegada'))->toBeTrue()
        ->and($resposta->json('data.0.bolsas_em_transito'))->toBe(2);

    $this->actingAs($hospital, 'hospital')
        ->postJson(route('gestao.hospital.pedidos.confirmar-chegada', $pedido->id_ped))
        ->assertOk()
        ->assertJsonPath('bolsas_adicionadas', 2)
        ->assertJsonPath('bolsas_recebidas', 2)
        ->assertJsonPath('entrega_parcial', false)
        ->assertJsonPath('pedido.status_ped', 'entregue');

    $this->assertDatabaseHas('pedido', [
        'id_ped' => $pedido->id_ped,
        'data_hora_recebimento_ped' => now()->toDateTimeString(),
    ]);

    $this->assertDatabaseHas('bolsa_sangue', [
        'id_ped' => $pedido->id_ped,
        'quant_bolsa' => 1,
        'disponibilidade_bolsa' => 'disponivel',
    ]);

    expect(DB::table('bolsa_sangue')
        ->where('id_ped', $pedido->id_ped)
        ->whereNotNull('data_hora_recebimento_bolsa')
        ->count())->toBe(2);
});

test('o envio reaproveita a bolsa quando a reserva esgotou o lote', function () {
    $hemocentro = Hemocentro::factory()->create();
    $hospital = Hospital::factory()->create();
    $funcionario = Funcionario::factory()->create(['cnes_hem' => $hemocentro->cnes_hem]);
    $pedido = josePedidoDeTeste($hospital, $hemocentro, [
        'status_ped' => 'pendente',
        'quant_ped' => 2,
        'tipo_sanguineo_ped' => 'O-',
    ]);

    DB::table('bolsa_sangue')->insert([
        'isbt' => 'LOTE-2',
        'cnes_hem' => $hemocentro->cnes_hem,
        'quant_bolsa' => 2,
        'tipo_bolsa' => 'O-',
        'disponibilidade_bolsa' => 'disponivel',
        'data_venc_bolsa' => today()->addDays(30)->toDateString(),
        'data_hora_coleta' => now()->subDay()->toDateTimeString(),
    ]);

    $acao = route('gestao.hemocentro.pedidos.status', $pedido->id_ped);

    $this->actingAs($funcionario, 'funcionario')->patch($acao, [
        'status' => 'em_separacao',
        'bolsas' => ['LOTE-2' => 2],
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('bolsa_sangue', [
        'isbt' => 'LOTE-2',
        'quant_bolsa' => 0,
        'disponibilidade_bolsa' => 'reservado',
    ]);

    $this->actingAs($funcionario, 'funcionario')->patch($acao, ['status' => 'enviado'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('bolsa_sangue', [
        'isbt' => 'LOTE-2',
        'id_ped' => $pedido->id_ped,
        'cnpj_hosp' => $hospital->cnpj_hosp,
        'quant_bolsa' => 1,
        'disponibilidade_bolsa' => 'em_transito',
    ])->assertDatabaseCount('bolsa_sangue', 2);

    expect(DB::table('bolsa_sangue')
        ->where('id_ped', $pedido->id_ped)
        ->where('disponibilidade_bolsa', 'em_transito')
        ->sum('quant_bolsa'))->toBe(2);
});
