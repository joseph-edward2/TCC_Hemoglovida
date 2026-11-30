<?php

use App\Models\Hospital;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('formulario antigo de alerta aponta para o painel autenticado', function () {
    $this->get(route('hemocentro.alertas'))
        ->assertOk()
        ->assertSee('data-url="'.route('gestao.hemocentro.alertas').'"', false);
});

test('rascunho antigo de alerta aponta para o painel autenticado', function () {
    $this->get(route('hemocentro.alertas'))
        ->assertOk()
        ->assertSee('id="btnSalvarRascunhoAlerta" data-url="'.route('gestao.hemocentro.alertas').'"', false);
});

test('campanha antiga aponta para o formulario autenticado', function () {
    $destino = route('gestao.hemocentro.alertas').'#form-campanha';

    $this->get(route('hemocentro.alertas'))
        ->assertOk()
        ->assertSee('id="formCampanha" data-url="'.$destino.'"', false);
});

test('requisicao do estoque antigo aponta para o painel autenticado', function () {
    $this->get(route('hospital.estoque'))
        ->assertOk()
        ->assertSee('id="btnRequisicao" data-url="'.route('gestao.hospital.pedidos').'"', false);
});

test('confirmacao do inventario antigo aponta para o estoque autenticado', function () {
    $this->get(route('hospital.estoque'))
        ->assertOk()
        ->assertSee('id="btnConfirmarInventario" data-url="'.route('gestao.hospital.estoque').'"', false);
});

test('formulario antigo de pedido aponta para o painel autenticado', function () {
    $this->get(route('hospital.pedidos'))
        ->assertOk()
        ->assertSee('id="formRequisicao" data-url="'.route('gestao.hospital.pedidos').'"', false);
});

test('requisicao do estoque legado aponta para o painel autenticado', function () {
    $this->actingAs(Hospital::factory()->create(), 'hospital')
        ->get(route('gestao.hospital.legado.estoque'))
        ->assertOk()
        ->assertSee('id="btnRequisicao" data-url="'.route('gestao.hospital.pedidos').'"', false);
});

test('confirmacao do inventario legado aponta para o estoque autenticado', function () {
    $this->actingAs(Hospital::factory()->create(), 'hospital')
        ->get(route('gestao.hospital.legado.estoque'))
        ->assertOk()
        ->assertSee('id="btnConfirmarInventario" data-url="'.route('gestao.hospital.estoque').'"', false);
});
