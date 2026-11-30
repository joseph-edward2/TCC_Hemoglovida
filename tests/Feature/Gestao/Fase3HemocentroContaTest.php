<?php

use App\Enums\CargoFuncionario;
use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('conta mostra os dados reais do funcionario logado', function () {
    $funcionario = Funcionario::factory()->create([
        'nome_fun' => 'Maria Souza',
        'tipo_fun' => CargoFuncionario::Responsavel->value,
    ]);

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hemocentro.usuario'))
        ->assertOk()
        ->assertSee('value="Maria Souza"', false)
        ->assertSee('value="'.$funcionario->getKey().'"', false)
        ->assertSee('value="Responsável"', false)
        ->assertDontSee('Walter White')
        ->assertDontSee('WalterWhite.png')
        ->assertDontSee('waltwhite@email.com')
        ->assertDontSee('76489-SP')
        ->assertDontSee('Auxiliar de Enfermagem')
        ->assertDontSee('senha1234')
        ->assertDontSee('45 dias');
});

test('conta escapa o nome do usuario ao renderizar em atributo HTML', function () {
    $nomePerigoso = '<script>alert(1)</script>';
    $funcionario = Funcionario::factory()->create(['nome_fun' => $nomePerigoso]);

    $this->actingAs($funcionario, 'funcionario')
        ->get(route('gestao.hemocentro.usuario'))
        ->assertOk()
        ->assertDontSee($nomePerigoso, false)
        ->assertSee('&lt;script&gt;', false);
});

test('conta mostra os dados reais do hemocentro logado', function () {
    $hemocentro = Hemocentro::factory()->create([
        'cnes_hem' => '7654321',
        'nome_hem' => 'Hemocentro Teste',
        'contato_hem' => '(11) 4000-0000',
    ]);

    $this->actingAs($hemocentro, 'hemocentro')
        ->get(route('gestao.hemocentro.usuario'))
        ->assertOk()
        ->assertSee('value="Hemocentro Teste"', false)
        ->assertSee('value="7654321"', false)
        ->assertSee('value="(11) 4000-0000"', false)
        ->assertDontSee('Walter White')
        ->assertDontSee('senha1234');
});
