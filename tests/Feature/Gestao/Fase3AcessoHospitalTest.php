<?php

use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('funcionario de hemocentro recebe pagina 403 amigavel no estoque do hospital', function () {
    $hemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->paraHemocentro($hemocentro)->create();

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hospital.estoque'))
        ->assertForbidden()
        ->assertSeeText('Acesso restrito')
        ->assertSee('href="'.route('gestao.hospital.login').'"', false);
});
