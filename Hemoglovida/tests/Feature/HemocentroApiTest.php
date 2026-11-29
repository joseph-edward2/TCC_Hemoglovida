<?php

use App\Models\Hemocentro;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('returns the hemocenters available for the authenticated donor', function () {
    doadorAutenticado();
    $hemocentro = Hemocentro::factory()->create([
        'nome' => 'Hemocentro Regional',
        'endereco' => 'Rua das Flores, 10',
    ]);

    $this->getJson('/api/v1/doador/hemocentros')
        ->assertOk()
        ->assertJsonPath('data.0.id', $hemocentro->id)
        ->assertJsonPath('data.0.cnes', $hemocentro->cnes)
        ->assertJsonPath('data.0.nome', $hemocentro->nome)
        ->assertJsonPath('data.0.endereco', $hemocentro->endereco);
});
