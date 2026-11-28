<?php

use App\Models\Doador;
use App\Models\Gestao\Hemocentro;
use App\Models\Notificacao;
use App\Services\AlertasParaDoadoresService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function alertaPersistido(Hemocentro $centro, array $dados = []): int
{
    return DB::table('evento')->insertGetId($dados + [
        'cnes_hem' => $centro->cnes_hem,
        'tipo_evento' => 'Alerta',
        'titulo_evento' => 'Alerta de sangue O+',
        'desc_evento' => 'Precisamos de doadores O+.',
        'data_hora_evento' => '2026-11-27 03:00:00',
        'local_evento' => 'Hemocentro Central',
        'expiracao_evento' => '2026-12-05',
        'tipos_sanguineos' => json_encode(['O+'], JSON_THROW_ON_ERROR),
        'urgencia' => 'Crítica',
        'publico_alvo' => 'Todos os doadores',
        'status_evento' => 'publicado',
        'cidade' => 'São Paulo',
        'uf' => 'SP',
        'raio_km' => 25,
    ], 'id_evento');
}

test('sincroniza alerta publicado para doadores compativeis com preferencia ativa', function () {
    $centro = Hemocentro::factory()->create();
    $compativel = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $incompativel = Doador::factory()->create(['tipo_sanguineo' => 'A+']);
    $semPreferencia = Doador::factory()->create([
        'tipo_sanguineo' => 'O+',
        'preferencias' => [...config('hemoglovida.preferencias_padrao'), 'alertas_hemocentros' => false],
    ]);

    $eventoId = alertaPersistido($centro);

    $criadas = app(AlertasParaDoadoresService::class)->sincronizar('Alerta', $eventoId);

    expect($criadas)->toBe(1)
        ->and(Notificacao::query()->where('doador_id', $compativel->id)->count())->toBe(1)
        ->and(Notificacao::query()->where('doador_id', $incompativel->id)->count())->toBe(0)
        ->and(Notificacao::query()->where('doador_id', $semPreferencia->id)->count())->toBe(0);

    $dados = Notificacao::query()->sole()->dados;

    expect($dados)->toHaveKeys(['evento_id', 'tipo_sanguineo', 'urgencia', 'cidade', 'uf', 'raio_km', 'expira_em'])
        ->and($dados['evento_id'])->toBe($eventoId)
        ->and($dados['tipo_sanguineo'])->toBe('O+')
        ->and($dados['urgencia'])->toBe('critico')
        ->and($dados['cidade'])->toBe('São Paulo')
        ->and($dados['uf'])->toBe('SP')
        ->and($dados['raio_km'])->toBe(25)
        ->and($dados['instituicao'])->toBe('Hemocentro Central')
        ->and($dados['doadores_atuais'])->toBe(0)
        ->and(array_key_exists('cpf', $dados))->toBeFalse();
});

test('reescreve notificacoes do alerta sem duplicar', function () {
    $centro = Hemocentro::factory()->create();
    $doador = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $eventoId = alertaPersistido($centro);
    $servico = app(AlertasParaDoadoresService::class);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1);

    $notificacao = Notificacao::query()->sole();
    $notificacaoId = $notificacao->id;
    $notificacao->update(['lida_em' => now()]);

    DB::table('evento')->where('id_evento', $eventoId)->update([
        'titulo_evento' => 'Alerta atualizado O+',
        'urgencia' => 'Alta',
    ]);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1)
        ->and(Notificacao::query()->where('doador_id', $doador->id)->count())->toBe(1)
        ->and(Notificacao::query()->sole()->id)->toBe($notificacaoId)
        ->and(Notificacao::query()->sole()->lida_em)->not->toBeNull()
        ->and(Notificacao::query()->sole()->titulo)->toBe('Alerta atualizado O+')
        ->and(Notificacao::query()->sole()->dados['urgencia'])->toBe('urgente');
});

test('rascunho pausa e remocao do alerta limpam as notificacoes', function () {
    $centro = Hemocentro::factory()->create();
    Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $eventoId = alertaPersistido($centro);
    $servico = app(AlertasParaDoadoresService::class);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1);

    DB::table('evento')->where('id_evento', $eventoId)->update(['status_evento' => 'pausado']);
    expect($servico->sincronizar('Alerta', $eventoId))->toBe(0)
        ->and(Notificacao::query()->count())->toBe(0);

    DB::table('evento')->where('id_evento', $eventoId)->update(['status_evento' => 'rascunho']);
    expect($servico->sincronizar('Alerta', $eventoId))->toBe(0);

    DB::table('evento')->where('id_evento', $eventoId)->update(['status_evento' => 'publicado']);
    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1);

    expect($servico->remover($eventoId))->toBe(1)
        ->and(Notificacao::query()->count())->toBe(0);
});

test('campanha nao gera pedido de doacao', function () {
    $centro = Hemocentro::factory()->create();
    Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $eventoId = alertaPersistido($centro, ['tipo_evento' => 'Campanha']);

    expect(app(AlertasParaDoadoresService::class)->sincronizar('Campanha', $eventoId))->toBe(0)
        ->and(Notificacao::query()->count())->toBe(0);
});

test('doador que perde elegibilidade tem o pedido removido e pode voltar', function () {
    $centro = Hemocentro::factory()->create();
    $doador = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $eventoId = alertaPersistido($centro);
    $servico = app(AlertasParaDoadoresService::class);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1)
        ->and(Notificacao::query()->count())->toBe(1);

    $doador->update([
        'preferencias' => [...config('hemoglovida.preferencias_padrao'), 'alertas_hemocentros' => false],
    ]);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(0)
        ->and(Notificacao::query()->count())->toBe(0);

    $doador->update([
        'preferencias' => [...config('hemoglovida.preferencias_padrao'), 'alertas_hemocentros' => true],
    ]);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1)
        ->and(Notificacao::query()->count())->toBe(1);
});
