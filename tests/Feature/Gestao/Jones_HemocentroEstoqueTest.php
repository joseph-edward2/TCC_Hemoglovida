<?php

use App\Models\Funcionario;
use App\Models\Gestao\Hemocentro;
use App\Models\Hospital;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('mostra o estoque por tipo sanguíneo apenas do hemocentro autenticado', function (string $guard) {
    $this->travelTo(Carbon::parse('2026-11-24 01:30:00', 'UTC'));

    $hemocentro = Hemocentro::factory()->create();
    $otherHemocentro = Hemocentro::factory()->create();
    $funcionario = Funcionario::factory()->create(['cnes_hem' => $hemocentro->cnes_hem]);

    $bag = ['cnes_hem' => $hemocentro->cnes_hem, 'tipo_bolsa' => 'O+', 'disponibilidade_bolsa' => 'disponivel'];
    DB::table('bolsa_sangue')->insert([
        $bag + ['isbt' => '00000000000000000001', 'quant_bolsa' => 40, 'data_venc_bolsa' => '2026-11-23', 'data_hora_coleta' => '2026-11-24 01:00:00'],
        ['tipo_bolsa' => ' o+ ', 'isbt' => '00000000000000000002', 'quant_bolsa' => 62, 'data_venc_bolsa' => '2026-11-30', 'data_hora_coleta' => '2026-10-25 03:00:00'] + $bag,
        $bag + ['isbt' => '00000000000000000003', 'quant_bolsa' => 3, 'data_venc_bolsa' => '2026-11-22', 'data_hora_coleta' => '2026-10-25 02:59:59'],
        $bag + ['isbt' => '00000000000000000004', 'quant_bolsa' => 8, 'data_venc_bolsa' => '2026-12-01', 'data_hora_coleta' => '2026-11-24 01:30:01'],
        ['disponibilidade_bolsa' => 'em_analise', 'isbt' => '00000000000000000005', 'quant_bolsa' => 2, 'data_venc_bolsa' => '2026-12-31', 'data_hora_coleta' => null] + $bag,
        ['cnes_hem' => $otherHemocentro->cnes_hem, 'isbt' => '00000000000000000006', 'quant_bolsa' => 900, 'data_venc_bolsa' => '2026-11-25', 'data_hora_coleta' => '2026-11-24 01:25:00'] + $bag,
        ['tipo_bolsa' => 'B+', 'disponibilidade_bolsa' => 'reservado', 'isbt' => '00000000000000000007', 'quant_bolsa' => 15, 'data_venc_bolsa' => '2026-12-30', 'data_hora_coleta' => '2026-11-01 03:00:00'] + $bag,
    ]);

    $this->actingAs($guard === 'hemocentro' ? $hemocentro : $funcionario, $guard)
        ->get(route('gestao.hemocentro.estoque'))
        ->assertOk()
        ->assertDontSeeText('Registrar Entrada')
        ->assertDontSee('js/gestao/hemocentro/estoque.js', false)
        ->assertSeeInOrder([
            '<section class="stock-grid">',
            '<span class="blood-type">O+</span>',
            '<span class="count-value">110</span>',
            'style="width:100%"',
            '110% do',
            '102 bolsas com validade em até 7 dias',
            '<span class="blood-type">A-</span>',
            '<span class="count-value">0</span>',
            'Nenhuma expiração próxima',
            '<span class="blood-type">B+</span>',
            '<span class="count-value">0</span>',
        ], false)
        ->assertSeeText('O estoque de O-, A-, A+, B-, B+, AB-, AB+ está abaixo de 20% da meta.')
        ->assertViewHas('collections', fn (array $collections): bool => array_column($collections['periods'], 'quantity') === [62, 0, 0, 0, 40])
        ->assertSeeHtml('<span class="total-value">102</span>')
        ->assertSeeInOrder([
            '<table class="table">',
            '00000000000000000004',
            '<td>8</td>',
            'Disponível',
            '00000000000000000001',
            '<td>40</td>',
            '00000000000000000002',
            '<td>62</td>',
        ], false)
        ->assertDontSeeText('00000000000000000003')
        ->assertDontSeeText('00000000000000000005')
        ->assertDontSeeText('00000000000000000006')
        ->assertSeeInOrder([
            '00000000000000000007',
            '<td>15</td>',
            '<span class="status-dot is-alert" aria-hidden="true"></span><span class="status-text is-alert">Reservado</span>',
        ], false)
        ->assertSeeText('Mostrando 1–4 de 4 registros');
})->with(['hemocentro', 'funcionario']);

test('mostra registro sem coleta na próxima página do inventário', function () {
    $hemocentro = Hemocentro::factory()->create();
    $bag = [
        'cnes_hem' => $hemocentro->cnes_hem,
        'tipo_bolsa' => 'A+',
        'quant_bolsa' => 1,
        'data_venc_bolsa' => '2026-12-31',
        'disponibilidade_bolsa' => 'disponivel',
    ];

    DB::table('bolsa_sangue')->insert(array_map(
        fn (int $number): array => $bag + [
            'isbt' => "ISBT-{$number}",
            'data_hora_coleta' => $number === 1 ? null : '2026-11-01 03:00:00',
        ],
        range(1, 6),
    ));

    $this->actingAs($hemocentro, 'hemocentro')
        ->get(route('gestao.hemocentro.estoque', ['page' => 2]))
        ->assertOk()
        ->assertSeeInOrder(['ISBT-1', '<td>—</td>', '31/12/2026</td>', 'Disponível'], false)
        ->assertDontSeeText('ISBT-2')
        ->assertSeeText('Mostrando 6–6 de 6 registros')
        ->assertSeeHtml('href="'.route('gestao.hemocentro.estoque', ['page' => 1]).'#inventario" rel="prev"');
});

test('mostra inventário vazio e zero coletas quando o hemocentro não tem bolsas', function () {
    $hemocentro = Hemocentro::factory()->create();

    $this->actingAs($hemocentro, 'hemocentro')
        ->get(route('gestao.hemocentro.estoque'))
        ->assertOk()
        ->assertSeeText('Nenhuma bolsa cadastrada.')
        ->assertSeeHtml('<span class="total-value">0</span>');
});

test('redireciona visitantes do estoque para o login', function () {
    $this->get(route('gestao.hemocentro.estoque'))->assertRedirectToRoute('gestao.hemocentro.login');
});

test('os cards contam só bolsas disponíveis e não vencidas, mas o inventário mostra as reservadas', function () {
    $this->travelTo(Carbon::parse('2026-11-24 01:30:00', 'UTC'));

    $hemocentro = Hemocentro::factory()->create();
    $otherHemocentro = Hemocentro::factory()->create();
    $hospital = Hospital::factory()->create();
    $bag = [
        'cnes_hem' => $hemocentro->cnes_hem,
        'tipo_bolsa' => 'O+',
        'quant_bolsa' => 1,
        'data_venc_bolsa' => '2026-12-31',
        'data_hora_coleta' => '2026-11-24 01:00:00',
        'disponibilidade_bolsa' => 'disponivel',
        'cnpj_hosp' => null,
    ];

    DB::table('bolsa_sangue')->insert([
        ['isbt' => 'VALIDA', 'quant_bolsa' => 5] + $bag,
        ['isbt' => 'RECUSADA', 'quant_bolsa' => 90, 'disponibilidade_bolsa' => 'recusada'] + $bag,
        ['isbt' => 'UTILIZADA', 'quant_bolsa' => 80, 'disponibilidade_bolsa' => 'utilizada'] + $bag,
        ['isbt' => 'DESCARTADA', 'quant_bolsa' => 70, 'disponibilidade_bolsa' => 'descartada'] + $bag,
        ['isbt' => 'RESERVADA', 'quant_bolsa' => 60, 'disponibilidade_bolsa' => 'reservada'] + $bag,
        ['isbt' => 'EM-ANALISE', 'quant_bolsa' => 50, 'disponibilidade_bolsa' => 'em_analise'] + $bag,
        ['isbt' => 'VENCIDA', 'quant_bolsa' => 40, 'data_venc_bolsa' => '2026-11-22'] + $bag,
        ['isbt' => 'OUTRO-HEMOCENTRO', 'quant_bolsa' => 900, 'cnes_hem' => $otherHemocentro->cnes_hem] + $bag,
        array_merge($bag, ['isbt' => 'NO-HOSPITAL', 'quant_bolsa' => 999, 'cnpj_hosp' => $hospital->cnpj_hosp]),
    ]);

    $this->actingAs($hemocentro, 'hemocentro')
        ->get(route('gestao.hemocentro.estoque'))
        ->assertOk()
        ->assertSeeInOrder([
            '<span class="blood-type">O+</span>',
            '<span class="count-value">5</span>',
            '5% do',
        ], false)
        ->assertViewHas('stockCards', fn (array $cards): bool => $cards['O+']['quantity'] === 5)
        ->assertSeeHtml('<span class="total-value">5</span>')
        ->assertSeeText('Mostrando 1–2 de 2 registros')
        ->assertSeeInOrder([
            'RESERVADA',
            '<td>60</td>',
            '<span class="status-dot is-alert" aria-hidden="true"></span><span class="status-text is-alert">Reservada</span>',
        ], false)
        ->assertDontSeeText('RECUSADA')
        ->assertDontSeeText('UTILIZADA')
        ->assertDontSeeText('DESCARTADA')
        ->assertDontSeeText('EM-ANALISE')
        ->assertDontSeeText('VENCIDA')
        ->assertDontSeeText('NO-HOSPITAL')
        ->assertDontSeeText('OUTRO-HEMOCENTRO');
});
