<?php

use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use App\Models\Hospital;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('troca de instituição desloga todos os guards e abre o login escolhido', function (string $instituicao, string $rotaLogin) {
    $hospital = Hospital::factory()->create();
    $hemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->create();

    $this->actingAs($hospital, 'hospital')
        ->actingAs($hemocentro, 'hemocentro')
        ->actingAs($funcionario, 'funcionario')
        ->post(route('instituicao.trocar', $instituicao))
        ->assertRedirectToRoute($rotaLogin);

    $this->assertGuest('hospital')
        ->assertGuest('hemocentro')
        ->assertGuest('funcionario');

    $this->get(route($rotaLogin))->assertOk();
})->with([
    'hemocentro' => ['hemocentro', 'gestao.hemocentro.login'],
    'hospital' => ['hospital', 'gestao.hospital.login'],
]);

test('tela de login do doador oferece atalhos para trocar de instituição', function () {
    $this->get(route('usuario.login'))
        ->assertOk()
        ->assertSee('action="'.route('instituicao.trocar', 'hemocentro').'"', false)
        ->assertSee('action="'.route('instituicao.trocar', 'hospital').'"', false)
        ->assertSeeText('Hemocentro')
        ->assertSeeText('Hospital');
});
