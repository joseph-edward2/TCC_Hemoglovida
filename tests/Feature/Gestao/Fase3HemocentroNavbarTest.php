<?php

use App\Models\Funcionario;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

$rotas = [
    'gestao.hemocentro.inicio',
    'gestao.hemocentro.atendimento',
    'gestao.hemocentro.estoque',
    'gestao.hemocentro.agendamento',
    'gestao.hemocentro.pedidos',
    'gestao.hemocentro.alertas',
    'gestao.hemocentro.triagem',
    'gestao.hemocentro.usuario',
];

test('navbar mostra o funcionario logado em vez do usuario mockado', function (string $rota) {
    $funcionario = Funcionario::factory()->create(['nome_fun' => 'Funcionário Real']);

    $this->actingAs($funcionario, 'funcionario')
        ->get(route($rota))
        ->assertOk()
        ->assertSeeText('Bem-vindo, Funcionário Real')
        ->assertDontSee('Walter White')
        ->assertDontSee('WalterWhite.png');
})->with($rotas);

test('menu das paginas autenticadas usa rotas nomeadas', function (string $rota) {
    $funcionario = Funcionario::factory()->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route($rota))
        ->assertOk()
        ->assertSee('href="'.route('gestao.hemocentro.inicio').'"', false)
        ->assertSee('href="'.route('gestao.hemocentro.usuario').'"', false)
        ->assertDontSee('href="Hem_', false);
})->with($rotas);
