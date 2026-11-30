<?php

use App\Models\Gestao\Hemocentro;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('returns the hemocenters available for the authenticated donor', function () {
    doadorAutenticado();
    $hemocentro = Hemocentro::factory()->create([
        'nome_hem' => 'Hemocentro Regional',
        'endereco_hem' => 'Rua das Flores, 10',
    ]);

    $this->getJson('/api/v1/doador/hemocentros')
        ->assertOk()
        ->assertJsonPath('data.0.id', $hemocentro->cnes_hem)
        ->assertJsonPath('data.0.cnes', $hemocentro->cnes_hem)
        ->assertJsonPath('data.0.nome', $hemocentro->nome_hem)
        ->assertJsonPath('data.0.endereco', $hemocentro->endereco_hem);
});
