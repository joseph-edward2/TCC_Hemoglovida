<?php

use App\Enums\StatusPedido;
use App\Models\BolsaSangue;
use App\Models\Gestao\Hemocentro;
use App\Models\Hospital;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('confere as reservas de um envio antigo e credita somente as unidades reservadas uma vez', function () {
    $this->freezeSecond();
    $hospital = Hospital::factory()->create();
    $outroHospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();
    $pedido = Pedido::factory()->noHospital($hospital)->create([
        'cnes_hem' => $hemocentro->cnes_hem, 'status_ped' => 'enviado',
        'tipo_sanguineo_ped' => 'O-', 'quant_ped' => 3, 'data_hora_envio_ped' => now()->subDay(),
    ]);
    $lote = BolsaSangue::factory()->noHemocentro($hemocentro)->create([
        'isbt' => 'LOTE-A', 'quant_bolsa' => 0, 'tipo_bolsa' => 'O-', 'disponibilidade_bolsa' => 'reservado',
    ]);
    $loteCompartilhado = BolsaSangue::factory()->noHemocentro($hemocentro)->noHospital($outroHospital)->create([
        'isbt' => 'LOTE-B', 'tipo_bolsa' => 'O-', 'disponibilidade_bolsa' => 'reservada',
        'paciente_destino_bolsa' => 'Outro paciente',
    ]);
    $pedido->lotesReservados()->attach([$lote->isbt => ['quantidade' => 2], $loteCompartilhado->isbt => ['quantidade' => 1]]);
    $confirmar = route('gestao.hospital.pedidos.confirmar-chegada', $pedido);
    $conferir = route('gestao.hospital.pedidos.bolsas-em-transito', $pedido);

    $this->actingAs($outroHospital, 'hospital')->getJson($conferir)->assertNotFound();
    $this->postJson($confirmar)->assertNotFound();
    $this->actingAs($hospital, 'hospital')->getJson(route('gestao.hospital.pedidos.listar'))
        ->assertOk()->assertJsonPath('data.0.pode_confirmar_chegada', true)->assertJsonPath('data.0.bolsas_em_transito', 3);
    $this->getJson($conferir)->assertOk()->assertJsonCount(2)
        ->assertJsonPath('0.isbt', 'LOTE-A')->assertJsonPath('0.quantidade_reservada', 2)
        ->assertJsonPath('1.quantidade_reservada', 1)->assertDontSee('Outro paciente');
    expect($pedido->bolsas()->count())->toBe(0);

    $this->postJson($confirmar)->assertOk()
        ->assertJsonPath('pedido.etapa', 5)->assertJsonPath('bolsas_adicionadas', 3);
    $this->postJson($confirmar)->assertConflict();
    $this->assertDatabaseHas('pedido', [
        'id_ped' => $pedido->id_ped, 'status_ped' => 'entregue', 'data_hora_recebimento_ped' => now(),
    ]);
    expect($pedido->bolsas()->doHospital($hospital->cnpj_hosp)->disponiveis()
        ->where('data_hora_envio_bolsa', now()->subDay())->where('data_hora_recebimento_bolsa', now())
        ->whereNull('paciente_destino_bolsa')->sum('quant_bolsa'))->toBe(3);
    $this->assertDatabaseHas('bolsa_sangue', ['isbt' => 'LOTE-A', 'id_ped' => $pedido->id_ped]);
    $this->assertDatabaseHas('bolsa_sangue', [
        'isbt' => 'LOTE-B', 'cnpj_hosp' => $outroHospital->cnpj_hosp, 'id_ped' => null,
        'quant_bolsa' => 1, 'paciente_destino_bolsa' => 'Outro paciente',
    ]);
});

test('bloqueia a chegada antes do envio ou após recusa mesmo com reserva', function (string $status) {
    $hospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();
    $pedido = Pedido::factory()->noHospital($hospital)->create(['cnes_hem' => $hemocentro->cnes_hem, 'status_ped' => $status]);
    $lote = BolsaSangue::factory()->noHemocentro($hemocentro)->create();
    $pedido->lotesReservados()->attach($lote, ['quantidade' => 1]);

    $this->actingAs($hospital, 'hospital')->postJson(route('gestao.hospital.pedidos.confirmar-chegada', $pedido))
        ->assertUnprocessable();

    expect($pedido->bolsas()->exists())->toBeFalse();
    $this->assertDatabaseHas('pedido', ['id_ped' => $pedido->id_ped, 'status_ped' => $status, 'data_hora_recebimento_ped' => null]);
})->with(['pendente', 'em_analise', 'em_separacao', 'recusado']);

test('entrega parcial não recria bolsas a partir da reserva original', function () {
    $hospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();
    $pedido = Pedido::factory()->noHospital($hospital)->create([
        'cnes_hem' => $hemocentro->cnes_hem, 'status_ped' => 'enviado', 'quant_ped' => 2,
    ]);
    $lote = BolsaSangue::factory()->noHemocentro($hemocentro)->create();
    $pedido->lotesReservados()->attach($lote, ['quantidade' => 2]);
    BolsaSangue::factory()->noHospital($hospital)->noHemocentro($hemocentro)->emTransito()->create(['id_ped' => $pedido->id_ped]);
    $rota = route('gestao.hospital.pedidos.confirmar-chegada', $pedido);

    $this->actingAs($hospital, 'hospital')->postJson($rota)->assertOk()->assertJsonPath('entrega_parcial', true);
    $this->postJson($rota)->assertConflict();

    expect($pedido->bolsas()->count())->toBe(1);
    expect($pedido->refresh()->status_ped)->toBe(StatusPedido::Enviado);
    expect($pedido->data_hora_recebimento_ped)->toBeNull();
});

test('finaliza pedido enviado com todas as bolsas já recebidas sem alterar o estoque', function () {
    $hospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();
    $pedido = Pedido::factory()->noHospital($hospital)->create([
        'cnes_hem' => $hemocentro->cnes_hem, 'status_ped' => 'enviado', 'quant_ped' => 1,
    ]);
    $bolsa = BolsaSangue::factory()->noHospital($hospital)->noHemocentro($hemocentro)->create([
        'id_ped' => $pedido->id_ped, 'disponibilidade_bolsa' => 'reservada', 'data_hora_recebimento_bolsa' => now()->subDay(),
    ]);

    $this->actingAs($hospital, 'hospital')->postJson(route('gestao.hospital.pedidos.confirmar-chegada', $pedido))
        ->assertOk()->assertJsonPath('bolsas_adicionadas', 0)->assertJsonPath('pedido.status_ped', 'entregue');

    expect($pedido->refresh()->data_hora_recebimento_ped)->not->toBeNull();
    $this->assertDatabaseHas('bolsa_sangue', ['isbt' => $bolsa->isbt, 'disponibilidade_bolsa' => 'reservada']);
    $this->assertDatabaseCount('bolsa_sangue', 1);
});

test('uma reserva inválida desfaz todo o recebimento do envio antigo', function () {
    $hospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();
    $pedido = Pedido::factory()->noHospital($hospital)->create([
        'cnes_hem' => $hemocentro->cnes_hem, 'status_ped' => 'enviado', 'quant_ped' => 2, 'tipo_sanguineo_ped' => 'O-',
    ]);
    $valido = BolsaSangue::factory()->noHemocentro($hemocentro)->create(['isbt' => 'A', 'tipo_bolsa' => 'O-']);
    $vencido = BolsaSangue::factory()->noHemocentro($hemocentro)->vencida()->create(['isbt' => 'B', 'tipo_bolsa' => 'O-']);
    $pedido->lotesReservados()->attach([$valido->isbt => ['quantidade' => 1], $vencido->isbt => ['quantidade' => 1]]);

    $this->actingAs($hospital, 'hospital')->postJson(route('gestao.hospital.pedidos.confirmar-chegada', $pedido))
        ->assertUnprocessable()->assertJsonValidationErrors('pedido');

    $this->assertDatabaseCount('bolsa_sangue', 2);
    expect($pedido->bolsas()->exists())->toBeFalse();
    expect($pedido->refresh()->data_hora_recebimento_ped)->toBeNull();
});
