<?php

use App\Models\Funcionario;
use App\Models\Hospital;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('redireciona funcionário do hospital para o estoque ao abrir o login do hospital', function () {
    $hospital = Hospital::factory()->create();
    $funcionario = Funcionario::factory()->paraHospital($hospital)->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hospital.login'))
        ->assertRedirectToRoute('gestao.hospital.estoque');
});

test('o hospital entra com CNPJ e senha e encerra a sessão', function () {
    $hospital = Hospital::factory()->create(['cnpj_hosp' => '11222333000181', 'senha_hosp' => 'senha-do-hospital']);
    $this->post(route('gestao.hospital.login.store'), ['login' => '11.222.333/0001-81', 'password' => 'incorreta'])->assertSessionHasErrors('password');
    $this->post(route('gestao.hospital.login.store'), ['login' => '11.222.333/0001-81', 'password' => 'senha-do-hospital'])->assertRedirectToRoute('gestao.hospital.estoque');
    $this->assertAuthenticatedAs($hospital, 'hospital');
    $this->post(route('gestao.hospital.logout'))->assertRedirectToRoute('gestao.hospital.login');
    $this->assertGuest('hospital');
});

test('telas do hospital usam avatar e logo locais com proporção correta', function () {
    $hospital = Hospital::factory()->create();

    $this->actingAs($hospital, 'hospital')->get(route('gestao.hospital.usuario'))
        ->assertOk()
        ->assertSee('/assets/avatar.jpg', false)
        ->assertDontSee('avatar_instituicao.jpg', false)
        ->assertDontSee('https://i.ibb.co', false);

    $this->post(route('gestao.hospital.logout'));

    $this->get(route('gestao.hospital.login'))
        ->assertOk()
        ->assertDontSee('https://i.ibb.co', false);

    expect(file_exists(public_path('assets/avatar.jpg')))->toBeTrue()
        ->and((string) file_get_contents(public_path('css/gestao/hospital/usuario_jose.css')))->toContain('object-fit: cover')
        ->and((string) file_get_contents(public_path('css/gestao/hospital/base_jose.css')))->toContain('object-fit: cover');
});
