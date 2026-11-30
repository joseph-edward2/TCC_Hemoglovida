<?php

use App\Enums\CargoFuncionario;
use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a conta da instituição vê o link de funcionários em todas as telas autenticadas', function (string $rota) {
    $hemocentro = Hemocentro::factory()->create();
    $link = 'href="'.route('gestao.hemocentro.funcionarios').'">Funcionários</a>';

    $this->actingAs($hemocentro, 'hemocentro')
        ->get(route($rota))
        ->assertOk()
        ->assertSee($link, false);
})->with([
    'visão geral' => 'gestao.hemocentro.inicio',
    'atendimento' => 'gestao.hemocentro.atendimento',
    'estoque' => 'gestao.hemocentro.estoque',
    'agendamentos' => 'gestao.hemocentro.agendamento',
    'pedidos' => 'gestao.hemocentro.pedidos',
    'alertas' => 'gestao.hemocentro.alertas',
    'minha conta' => 'gestao.hemocentro.usuario',
    'triagem' => 'gestao.hemocentro.triagem',
]);

test('o responsável do hemocentro vê o link de funcionários', function () {
    $hemocentro = Hemocentro::factory()->create();
    $responsavel = Funcionario::factory()->paraHemocentro($hemocentro)->create([
        'cpf_fun' => '28001238938',
        'tipo_fun' => CargoFuncionario::Responsavel->value,
    ]);
    $link = 'href="'.route('gestao.hemocentro.funcionarios').'">Funcionários</a>';

    $this->actingAs($responsavel, 'funcionario')
        ->get(route('gestao.hemocentro.inicio'))
        ->assertOk()
        ->assertSee($link, false);
});

test('o administrativo do hemocentro não vê o link de funcionários', function () {
    $hemocentro = Hemocentro::factory()->create();
    $administrativo = Funcionario::factory()->paraHemocentro($hemocentro)->create([
        'cpf_fun' => '11144477735',
        'tipo_fun' => CargoFuncionario::Administrativo->value,
    ]);

    $this->actingAs($administrativo, 'funcionario')
        ->get(route('gestao.hemocentro.inicio'))
        ->assertOk()
        ->assertDontSee('href="'.route('gestao.hemocentro.funcionarios').'"', false);
});
