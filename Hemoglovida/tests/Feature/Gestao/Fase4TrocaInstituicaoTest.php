<?php

use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use App\Models\Hospital;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('funcionario de hospital abre o login do hemocentro sem receber 403', function () {
    $hospital = Hospital::factory()->create();
    $funcionario = Funcionario::factory()->paraHospital($hospital)->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hemocentro.login'))
        ->assertOk()
        ->assertSee('action="'.route('gestao.hemocentro.login.store').'"', false)
        ->assertDontSeeText('Acesso restrito');
});

test('funcionario de hemocentro abre o login do hospital sem receber 403', function () {
    $hemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->paraHemocentro($hemocentro)->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hospital.login'))
        ->assertOk()
        ->assertSee('action="'.route('gestao.hospital.login.store').'"', false)
        ->assertDontSeeText('Acesso restrito');
});

test('funcionario de hemocentro continua indo para o painel ao abrir o login do hemocentro', function () {
    $hemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->paraHemocentro($hemocentro)->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hemocentro.login'))
        ->assertRedirectToRoute('gestao.hemocentro.inicio');
});

test('hospital autenticado continua indo para o estoque ao abrir o login do hospital', function () {
    $hospital = Hospital::factory()->create();

    $this->actingAs($hospital, 'hospital')
        ->get(route('gestao.hospital.login'))
        ->assertRedirectToRoute('gestao.hospital.estoque');
});

test('login no hemocentro funciona depois de sessao de hospital ser limpa', function () {
    $hospital = Hospital::factory()->create();
    $funcionarioHospital = Funcionario::factory()->paraHospital($hospital)->create();
    $hemocentro = Hemocentro::factory()->create(['cnes_hem' => '0123456']);

    $this->actingAs($funcionarioHospital, 'funcionario')
        ->post(route('gestao.hemocentro.login.store'), [
            'login' => $hemocentro->cnes_hem,
            'password' => 'test-password',
        ])
        ->assertRedirectToRoute('gestao.hemocentro.inicio');

    $this->assertAuthenticatedAs($hemocentro, 'hemocentro');
    $this->assertGuest('funcionario');
});

test('403 do hemocentro mostra mensagem e link do hemocentro', function () {
    $hospital = Hospital::factory()->create();
    $funcionario = Funcionario::factory()->paraHospital($hospital)->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hemocentro.inicio'))
        ->assertForbidden()
        ->assertSeeText('hemocentro')
        ->assertSee('href="'.route('gestao.hemocentro.login').'"', false)
        ->assertDontSee('href="'.route('gestao.hospital.login').'"', false);
});

test('403 do hospital continua com mensagem e link do hospital', function () {
    $hemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->paraHemocentro($hemocentro)->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hospital.estoque'))
        ->assertForbidden()
        ->assertSeeText('hospital')
        ->assertSee('href="'.route('gestao.hospital.login').'"', false)
        ->assertDontSee('href="'.route('gestao.hemocentro.login').'"', false);
});
