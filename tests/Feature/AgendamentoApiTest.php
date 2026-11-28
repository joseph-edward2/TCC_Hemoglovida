<?php

use App\Models\Agendamento;
use App\Models\Doador;
use App\Models\Evento;
use App\Models\Hemocentro;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function agendamentoPayload(Evento $evento, string $dataHora): array
{
    return [
        'id_evento' => $evento->id,
        'cnes_hem' => $evento->hemocentro->cnes,
        'data_hora_agendamento' => $dataHora,
    ];
}

it('returns 401 when an unauthenticated request accesses appointments', function () {
    $this->getJson('/api/v1/doador/agendamentos')->assertUnauthorized();
});

it('returns the next available event for the authenticated donor', function () {
    doadorAutenticado();
    $hemocentro = Hemocentro::factory()->create();
    $evento = Evento::factory()->for($hemocentro)->create([
        'data_hora' => now()->addDay(),
    ]);

    $this->getJson('/api/v1/doador/agendamentos/disponibilidade')
        ->assertOk()
        ->assertJsonPath('data.id_evento', $evento->id)
        ->assertJsonPath('data.cnes_hem', $hemocentro->cnes);
});

it('creates an appointment for the authenticated donor', function () {
    $doador = doadorAutenticado();
    $hemocentro = Hemocentro::factory()->create();
    $evento = Evento::factory()->for($hemocentro)->create();
    $dataHora = now()->addDay()->setTime(9, 0)->format('Y-m-d H:i:s');

    $response = $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($evento, $dataHora));

    $response->assertCreated()
        ->assertJsonPath('data.id_evento', $evento->id)
        ->assertJsonPath('data.cnes_hem', $hemocentro->cnes)
        ->assertJsonPath('data.status', 'agendado')
        ->assertJsonMissing(['cpf_doador']);
    $this->assertDatabaseHas('agendamentos', [
        'cpf_doador' => $doador->cpf_doador,
        'evento_id' => $evento->id,
        'hemocentro_id' => $hemocentro->id,
        'status' => 'agendado',
    ]);
});

it('returns 422 when an appointment is scheduled in the past', function () {
    doadorAutenticado();
    $evento = Evento::factory()->create();

    $response = $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload(
        $evento,
        now()->subMinute()->format('Y-m-d H:i:s'),
    ));

    $response->assertUnprocessable()
        ->assertInvalid(['data_hora_agendamento']);
});

it('returns 422 when the time is already booked at the hemocenter', function () {
    doadorAutenticado();
    $hemocentro = Hemocentro::factory()->create();
    $evento = Evento::factory()->for($hemocentro)->create();
    $dataHora = now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s');
    Agendamento::factory()->create([
        'hemocentro_id' => $hemocentro->id,
        'evento_id' => $evento->id,
        'data_hora_agendamento' => $dataHora,
    ]);

    $response = $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($evento, $dataHora));

    $response->assertUnprocessable()
        ->assertInvalid(['data_hora_agendamento']);
});

it('lists only the appointments belonging to the authenticated donor', function () {
    $doador = doadorAutenticado();
    $firstAppointment = Agendamento::factory()->create(['cpf_doador' => $doador->cpf_doador]);
    Agendamento::factory()->create();

    $response = $this->getJson('/api/v1/doador/agendamentos');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $firstAppointment->id)
        ->assertJsonMissing(['cpf_doador']);
});

it('updates an appointment to another available future time', function () {
    $doador = doadorAutenticado();
    $hemocentro = Hemocentro::factory()->create();
    $evento = Evento::factory()->for($hemocentro)->create();
    $agendamento = Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentro->id,
        'evento_id' => $evento->id,
        'data_hora_agendamento' => now()->addDay()->setTime(9, 0),
    ]);
    $novaDataHora = now()->addDays(2)->setTime(14, 0)->format('Y-m-d H:i:s');

    $response = $this->putJson("/api/v1/doador/agendamentos/{$agendamento->id}", [
        'data_hora_agendamento' => $novaDataHora,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.id', $agendamento->id);
    $this->assertDatabaseHas('agendamentos', [
        'id' => $agendamento->id,
        'data_hora_agendamento' => $novaDataHora,
    ]);
});

it('returns 404 when another authenticated donor accesses an appointment', function () {
    $doador = doadorAutenticado();
    $agendamento = Agendamento::factory()->create(['cpf_doador' => $doador->cpf_doador]);
    $outroDoador = Doador::factory()->create();

    $this->actingAs($outroDoador, 'doador');
    session()->put('doador_senha_carimbo', $outroDoador->getAuthPassword());

    $this->getJson("/api/v1/doador/agendamentos/{$agendamento->id}")
        ->assertNotFound();
});

it('cancels an appointment and releases its time', function () {
    $doador = doadorAutenticado();
    $hemocentro = Hemocentro::factory()->create();
    $evento = Evento::factory()->for($hemocentro)->create();
    $dataHora = now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s');
    $agendamento = Agendamento::factory()->create([
        'cpf_doador' => $doador->cpf_doador,
        'hemocentro_id' => $hemocentro->id,
        'evento_id' => $evento->id,
        'data_hora_agendamento' => $dataHora,
    ]);

    $response = $this->deleteJson("/api/v1/doador/agendamentos/{$agendamento->id}");

    $response->assertOk()
        ->assertJsonPath('data.status', 'cancelado');
    $this->assertDatabaseHas('agendamentos', ['id' => $agendamento->id, 'status' => 'cancelado']);

    $outroDoador = Doador::factory()->create();
    $this->actingAs($outroDoador, 'doador');
    session()->put('doador_senha_carimbo', $outroDoador->getAuthPassword());

    $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($evento, $dataHora))
        ->assertCreated();
});
