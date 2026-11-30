<?php

use App\Models\Agendamento;
use App\Models\Gestao\Agendamento as Atendimento;
use App\Models\Gestao\Evento;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 06:00', 'America/Sao_Paulo'));
});

function eventoParaAgendar(): Evento
{
    return Evento::factory()->create(['data_hora_evento' => now()->subDay()]);
}

function agendamentoPayload(Evento $evento, string $dataHora = '2026-11-30 09:00:00'): array
{
    return ['id_evento' => $evento->id_evento, 'cnes_hem' => $evento->cnes_hem, 'data_hora_agendamento' => $dataHora];
}

it('returns 401 when an unauthenticated request accesses appointments', function () {
    $this->getJson('/api/v1/doador/agendamentos')->assertUnauthorized();
});

it('offers published events at the selected center within their dates and saved hours', function () {
    doadorAutenticado();
    $event = eventoParaAgendar();
    eventoParaAgendar();
    $event->forceFill(['expiracao_evento' => '2026-12-03'])->save();
    $day = ['open' => true, 'start' => '09:30', 'end' => '11:30', 'cap' => 1];
    $this->actingAs($event->hemocentro, 'hemocentro')->putJson(route('gestao.hemocentro.agendamento.update'), [
        'revision' => 0,
        'pattern' => array_fill(0, 7, $day), 'blocked' => ['2026-12-02'],
        'overrides' => [['date' => '2026-12-03', 'open' => true, 'horarios' => [
            ['start' => '14:15', 'end' => '14:45', 'vagas' => 2, 'active' => true],
        ]]],
    ])->assertOk()->assertJsonPath('revision', 1);
    $url = '/api/v1/doador/agendamentos/disponibilidade?mes=2026-12&cnes='.$event->cnes_hem;

    $this->getJson($url)->assertOk()->assertJsonPath('data.cnes_hem', $event->cnes_hem)
        ->assertJsonPath('data.dias', ['2026-12-01' => ['09:30' => $event->id_evento], '2026-12-03' => ['14:15' => $event->id_evento]]);
    foreach (['2026-12-02 09:30:00', '2026-12-03 09:30:00', '2026-12-01 10:30:00'] as $hora) {
        $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($event, $hora))
            ->assertUnprocessable()->assertInvalid('data_hora_agendamento');
    }
    $event->forceFill(['status_evento' => 'rascunho'])->save();
    $this->getJson($url)->assertOk()->assertJsonCount(0, 'data.dias');
    $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($event, '2026-12-01 09:30:00'))
        ->assertUnprocessable()->assertInvalid('id_evento');
    $this->assertDatabaseEmpty('agendamento');
});

it('shows the donor booking in atendimento and records its collection in the donor history', function () {
    $doador = doadorAutenticado();
    $event = eventoParaAgendar();
    $response = $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($event))
        ->assertCreated()->assertJsonPath('data.id_evento', $event->id_evento)
        ->assertJsonPath('data.cnes_hem', $event->cnes_hem)->assertJsonPath('data.status', 'agendado')
        ->assertJsonMissing(['cpf_doador']);
    $id = $response->json('data.id');
    $registro = Atendimento::sole();
    $this->assertDatabaseHas('agendamento', ['protocolo_agendamento' => $registro->getKey(), 'cpf_doador' => $doador->cpf_doador,
        'cnes_hem' => $event->cnes_hem, 'id_evento' => $event->id_evento, 'data_hora_agendamento' => '2026-11-30 12:00:00']);
    $this->getJson('/api/v1/doador/agendamentos/disponibilidade?cnes='.$event->cnes_hem)
        ->assertJsonMissingPath('data.dias.2026-11-30.09:00');
    $this->actingAs($event->hemocentro, 'hemocentro')->get(route('gestao.hemocentro.atendimento'))
        ->assertOk()->assertSeeText($doador->nome_doador)->assertSeeText('09:00');
    $this->getJson(route('gestao.hemocentro.agendamento'))->assertJsonPath('bookings.2026-11-30.09:00', 1);
    $this->postJson(route('gestao.hemocentro.atendimento.chegada', $registro))->assertOk();
    $this->postJson(route('gestao.hemocentro.atendimento.concluir', $registro))->assertOk();
    $this->getJson('/api/v1/doador/caderneta/'.$id)->assertOk()->assertJsonPath('data.status', 'realizado');
});

it('returns 422 when an appointment is scheduled in the past', function () {
    doadorAutenticado();
    $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload(eventoParaAgendar(), '2026-11-29 09:00:00'))
        ->assertUnprocessable()->assertInvalid(['data_hora_agendamento']);
});

it('counts existing bookings throughout the configured interval and rejects a full slot', function () {
    doadorAutenticado();
    $event = eventoParaAgendar();
    $event->hemocentro->forceFill(['configuracao_agenda' => json_encode([
        'pattern' => array_fill(0, 7, ['open' => true, 'start' => '09:00', 'end' => '10:00', 'cap' => 2]),
        'overrides' => [], 'blocked' => [],
    ])])->save();
    Atendimento::factory()->create(['cnes_hem' => $event->cnes_hem, 'id_evento' => $event->id_evento,
        'data_hora_agendamento' => '2026-11-30 12:30:00']);
    $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($event))->assertCreated();
    doadorAutenticado();
    $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($event))
        ->assertUnprocessable()->assertInvalid('data_hora_agendamento');
    $this->assertDatabaseCount('agendamento', 2);
});

it('lists only appointments belonging to the authenticated donor including historical records', function () {
    $doador = doadorAutenticado();
    $firstAppointment = Agendamento::factory()->create(['cpf_doador' => $doador->cpf_doador]);
    Agendamento::factory()->create();
    $this->getJson('/api/v1/doador/agendamentos')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $firstAppointment->id)->assertJsonMissing(['cpf_doador']);
});

it('updates the booking time in both calendars', function () {
    doadorAutenticado();
    $evento = eventoParaAgendar();
    $id = $this->postJson('/api/v1/doador/agendamentos', agendamentoPayload($evento))->assertCreated()->json('data.id');
    $this->putJson("/api/v1/doador/agendamentos/$id", ['data_hora_agendamento' => '2026-12-01T17:00:00Z'])
        ->assertOk()->assertJsonPath('data.id', $id);
    $this->assertDatabaseHas('agendamento', ['agendamento_doador_id' => $id, 'data_hora_agendamento' => '2026-12-01 17:00:00']);
    $this->assertDatabaseHas('agendamentos', ['id' => $id, 'data_hora_agendamento' => '2026-12-01 17:00:00']);
});

it('returns 404 when another authenticated donor accesses an appointment', function () {
    $doador = doadorAutenticado();
    $agendamento = Agendamento::factory()->create(['cpf_doador' => $doador->cpf_doador]);
    doadorAutenticado();
    $this->getJson("/api/v1/doador/agendamentos/{$agendamento->id}")->assertNotFound();
});

it('cancels an appointment and lets the donor book the released time again', function () {
    doadorAutenticado();
    $payload = agendamentoPayload(eventoParaAgendar());
    $id = $this->postJson('/api/v1/doador/agendamentos', $payload)->assertCreated()->json('data.id');
    $this->deleteJson("/api/v1/doador/agendamentos/$id")->assertOk()->assertJsonPath('data.status', 'cancelado');
    $this->assertDatabaseHas('agendamento', ['agendamento_doador_id' => $id, 'status_agendamento' => 'cancelado']);
    $this->postJson('/api/v1/doador/agendamentos', $payload)->assertCreated();
    $this->assertDatabaseCount('agendamento', 1);
    $this->assertDatabaseHas('agendamento', ['status_agendamento' => 'agendado']);
});
