# Integração Alertas Hemocentro → Pedidos do Doador Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Publicar um alerta do hemocentro deve gerar notificações `pedido_doacao` para doadores compatíveis, visíveis na tela de pedidos e filtráveis por cidade/raio/tipo sanguíneo.

**Architecture:** `evento` continua sendo a fonte do painel institucional e `notificacoes` continua sendo a fonte da API do doador. Um serviço isolado converte alertas publicados em notificações e remove/recria quando o alerta muda, usando `NotificacaoService` para tipo, lista branca e preferência. Nenhuma chave existente do JSON consumido pelo front é alterada.

**Tech Stack:** Laravel 13.35.0, PHP 8.4.25, Pest, SQLite, Blade, Laravel Pint.

**Spec:** `docs/superpowers/specs/2026-11-27-alertas-hemocentro-pedidos-doador-design.md`

## Global Constraints

- Working dir: `D:\Resenhas\Hemoglovida-unificado\Hemoglovida-Unificado`.
- Não instalar nem atualizar dependências.
- Não alterar `public/js/usuario/pedidos.js`, `public/css/usuario/pedidos.css` nem `resources/views/usuario/pedidos.blade.php`.
- Campanhas (`tipo_evento = Campanha`) não geram `pedido_doacao` nesta rodada.
- O doador não tem coordenadas; `raio_km` é metadado do alerta e o filtro de distância continua calculado a partir da cidade escolhida na tela.
- Rodar `vendor/bin/pint --format agent <arquivos>` após qualquer mudança PHP; `--dirty` não funciona porque o diretório não é Git.
- Rodar `php artisan test --compact`, `node --test tests/*.mjs` e `php storage/app/check-hashes.php` ao final.
- Não modificar arquivos listados em `storage/app/hashes-congelados.txt`; as linhas congeladas de `routes/web.php` devem permanecer idênticas.
- Comandos de criação de testes: `php artisan make:test --pest <Nome> --no-interaction`.
- Não há repositório Git; etapas de commit documentam o comando equivalente, mas não devem ser executadas aqui.

## Review Focus

- Doador com `alertas_hemocentros = false` não deve receber o alerta — teste em Task 2 e Task 3.
- Doador com tipo sanguíneo incompatível não deve receber o alerta — teste em Task 3.
- Editar um alerta publicado não pode duplicar notificações — testes em Task 3 e Task 4.
- Alerta pausado, excluído ou com `expira_em` vencido não pode aparecer na tela — testes em Task 3, Task 4 e Task 5.
- Os filtros existentes de cidade/raio/tipo sanguíneo precisam continuar funcionando com os novos dados — testes em Task 1 e Task 5.

---

### Task 1: Localidade do alerta no formulário e no banco

**Files:**
- Create: `database/migrations/2026_11_27_231548_add_localizacao_to_evento_table.php`
- Modify: `app/Http/Requests/SalvarEventoRequest.php`
- Modify: `app/Http/Controllers/HemocentroAlertaController.php:64-79`
- Modify: `resources/views/gestao/hemocentro/form-evento.blade.php`
- Modify: `tests/Feature/Gestao/Jones_HemocentroAlertasTest.php:32-47`

**Interfaces:**
- Consumes: `config('hemoglovida.cidades')` com chaves `lat`, `lng`, `uf`.
- Produces: colunas `evento.cidade`, `evento.uf`, `evento.raio_km`; `SalvarEventoRequest::dadosEvento()` retorna essas chaves; a view recebe `$cities`.

- [ ] **Step 1: Escrever o teste que falha**

Adicione ao final de `tests/Feature/Gestao/Jones_HemocentroAlertasTest.php`:

```php
test('alerta exige cidade e raio validos e grava a uf derivada', function () {
    $center = Hemocentro::factory()->create();
    $this->actingAs($center, 'hemocentro');

    $dados = jonesDadosFormularioEvento();
    unset($dados['cidade'], $dados['raio_km']);

    $this->post(route('gestao.hemocentro.eventos.store', 'alerta'), $dados)
        ->assertSessionHasErrors(['cidade', 'raio_km']);

    $this->post(route('gestao.hemocentro.eventos.store', 'alerta'), $dados + [
        'cidade' => 'Atlantida',
        'raio_km' => 0,
    ])->assertSessionHasErrors(['cidade', 'raio_km']);

    $this->post(route('gestao.hemocentro.eventos.store', 'alerta'), $dados + [
        'cidade' => 'São Paulo',
        'raio_km' => 25,
    ])->assertRedirectToRoute('gestao.hemocentro.alertas')->assertSessionHasNoErrors();

    $this->assertDatabaseHas('evento', [
        'cidade' => 'São Paulo',
        'uf' => 'SP',
        'raio_km' => 25,
    ]);

    $this->get(route('gestao.hemocentro.alertas'))
        ->assertOk()
        ->assertSee('name="cidade"', false)
        ->assertSee('name="raio_km"', false);
});
```

Em `jonesDadosFormularioEvento()`, inclua os novos campos:

```php
return [
    'titulo' => 'Coleta de férias', 'local' => 'Sala 2', 'mensagem' => 'Doação <especial>',
    'tipos' => ['O-', 'A+'], 'urgencia' => 'Crítica', 'publico' => 'Novos doadores',
    'inicio' => '2026-11-24', 'expiracao' => '2026-11-30', 'status' => 'rascunho',
    'cidade' => 'São Paulo', 'raio_km' => 25,
];
```

- [ ] **Step 2: Rodar o teste e confirmar que falha**

Run: `php artisan test --compact tests/Feature/Gestao/Jones_HemocentroAlertasTest.php --filter=alerta_exige_cidade_e_raio_validos_e_grava_a_uf_derivada`
Expected: FAIL com coluna `cidade` ausente e erro de validação não produzido.

- [ ] **Step 3: Criar a migration**

Run: `php artisan make:migration add_localizacao_to_evento_table --no-interaction`

Substitua o conteúdo de `database/migrations/2026_11_27_231548_add_localizacao_to_evento_table.php` por:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('evento')) {
            return;
        }

        Schema::table('evento', function (Blueprint $table): void {
            if (! Schema::hasColumn('evento', 'cidade')) {
                $table->string('cidade', 120)->nullable();
            }
            if (! Schema::hasColumn('evento', 'uf')) {
                $table->string('uf', 2)->nullable();
            }
            if (! Schema::hasColumn('evento', 'raio_km')) {
                $table->unsignedInteger('raio_km')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('evento')) {
            return;
        }

        Schema::table('evento', function (Blueprint $table): void {
            $table->dropColumn(['cidade', 'uf', 'raio_km']);
        });
    }
};
```

- [ ] **Step 4: Atualizar validação e persistência**

Em `app/Http/Requests/SalvarEventoRequest.php`, comece `rules()` com `$ehAlerta = $this->route('categoria') === 'alerta';` e adicione:

```php
$cidades = array_keys(config('hemoglovida.cidades', []));

'cidade' => $ehAlerta
    ? ['required', 'string', Rule::in($cidades)]
    : ['nullable', 'string', Rule::in($cidades)],
'raio_km' => $ehAlerta
    ? ['required', 'integer', 'min:1', 'max:500']
    : ['nullable', 'integer', 'min:1', 'max:500'],
```

Em `messages()`, adicione:

```php
'cidade.required' => 'Informe a cidade do alerta.',
'cidade.in' => 'Selecione uma cidade válida.',
'raio_km.required' => 'Informe o raio de alcance do alerta.',
'raio_km.min' => 'O raio deve estar entre 1 e 500 km.',
'raio_km.max' => 'O raio deve estar entre 1 e 500 km.',
```

Atualize o PHPDoc de `dadosEvento()` para:

```php
/** @return array{titulo_evento: string, local_evento: string, desc_evento: ?string, data_hora_evento: CarbonImmutable, expiracao_evento: ?string, tipos_sanguineos: string, urgencia: string, publico_alvo: string, status_evento: string, cidade: ?string, uf: ?string, raio_km: ?int} */
```

Adicione ao array retornado:

```php
'cidade' => $this->validated('cidade'),
'uf' => $this->ufParaCidade($this->validated('cidade')),
'raio_km' => $this->validated('raio_km'),
```

Adicione o método:

```php
private function ufParaCidade(?string $cidade): ?string
{
    if ($cidade === null) {
        return null;
    }

    $uf = config("hemoglovida.cidades.$cidade.uf");

    return is_string($uf) ? $uf : null;
}
```

- [ ] **Step 5: Expor cidades na view e adicionar os campos no formulário**

Em `HemocentroAlertaController::index()`, adicione ao array da view:

```php
'cities' => array_keys(config('hemoglovida.cidades', [])),
```

Em `resources/views/gestao/hemocentro/form-evento.blade.php`, depois do bloco do campo `local`, adicione:

```blade
<div class="form-row">
  <div class="form-group form-group--half">
    <label class="form-label" for="{{ $categoria }}-cidade">Cidade do alerta</label>
    <select class="form-select" id="{{ $categoria }}-cidade" name="cidade" @required($isAlert)>
      <option value="">Selecione a cidade</option>
      @foreach ($cities as $city)
        <option value="{{ $city }}" @selected($city === $value('cidade', $event?->cidade))>{{ $city }}</option>
      @endforeach
    </select>
  </div>
  <div class="form-group form-group--half">
    <label class="form-label" for="{{ $categoria }}-raio">Raio de alcance (km)</label>
    <input class="form-input" id="{{ $categoria }}-raio" type="number" name="raio_km" min="1" max="500" value="{{ $value('raio_km', $event?->raio_km !== null ? (string) $event->raio_km : null) }}" @required($isAlert)>
  </div>
</div>
```

- [ ] **Step 6: Rodar o teste e confirmar que passa**

Run: `php artisan test --compact tests/Feature/Gestao/Jones_HemocentroAlertasTest.php --filter=alerta_exige_cidade_e_raio_validos_e_grava_a_uf_derivada`
Expected: PASS.

- [ ] **Step 7: Rodar a suíte do controller**

Run: `php artisan test --compact tests/Feature/Gestao/Jones_HemocentroAlertasTest.php`
Expected: PASS; os testes existentes continuam verdes com os novos campos no helper.

- [ ] **Step 8: Commit (quando houver Git)**

Sem Git neste diretório; não executar nada. Em um clone com Git:

```bash
git add database/migrations/2026_11_27_231548_add_localizacao_to_evento_table.php app/Http/Requests/SalvarEventoRequest.php app/Http/Controllers/HemocentroAlertaController.php resources/views/gestao/hemocentro/form-evento.blade.php tests/Feature/Gestao/Jones_HemocentroAlertasTest.php
git commit -m "feat: adiciona localidade e raio ao alerta do hemocentro"
```

---

### Task 2: Preferência consultável e lista branca ampliada

**Files:**
- Modify: `app/Services/NotificacaoService.php:100-111`
- Modify: `config/hemoglovida.php:57-67`
- Modify: `tests/Feature/DoadorNotificacoesTest.php`

**Interfaces:**
- Consumes: `NotificacaoService::deveNotificar()` privado existente.
- Produces: `NotificacaoService::deveNotificarDoador(Doador $doador, string $tipo): bool`.

- [ ] **Step 1: Escrever o teste que falha**

Adicione ao final de `tests/Feature/DoadorNotificacoesTest.php`:

```php
test('servico expoe a verificacao de preferencia por tipo', function () {
    $comAlerta = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $semAlerta = Doador::factory()->create([
        'tipo_sanguineo' => 'O+',
        'preferencias' => [...config('hemoglovida.preferencias_padrao'), 'alertas_hemocentros' => false],
    ]);

    $servico = app(NotificacaoService::class);

    expect($servico->deveNotificarDoador($comAlerta, 'pedido_doacao'))->toBeTrue()
        ->and($servico->deveNotificarDoador($semAlerta, 'pedido_doacao'))->toBeFalse();
});
```

- [ ] **Step 2: Rodar o teste e confirmar que falha**

Run: `php artisan test --compact tests/Feature/DoadorNotificacoesTest.php --filter=servico_expoe_a_verificacao_de_preferencia_por_tipo`
Expected: FAIL com `Call to undefined method App\Services\NotificacaoService::deveNotificarDoador()`.

- [ ] **Step 3: Implementar o método público**

Em `app/Services/NotificacaoService.php`, adicione antes de `deveNotificar()`:

```php
public function deveNotificarDoador(Doador $doador, string $tipo): bool
{
    $this->validarTipo($tipo);

    return $this->deveNotificar($doador, config('hemoglovida.preferencias_notificacao.'.$tipo));
}
```

- [ ] **Step 4: Ampliar a lista branca**

Em `config/hemoglovida.php`, dentro de `dados_permitidos.pedido_doacao`, acrescente:

```php
'evento_id',
'expira_em',
'raio_km',
```

A lista deve ficar com `tipo_sanguineo`, `instituicao`, `motivo`, `urgencia`, `meta_doadores`, `doadores_atuais`, `cidade`, `uf`, `evento_id`, `expira_em`, `raio_km`.

- [ ] **Step 5: Rodar os testes de notificação**

Run: `php artisan test --compact tests/Feature/DoadorNotificacoesTest.php`
Expected: PASS.

- [ ] **Step 6: Commit (quando houver Git)**

Sem Git neste diretório; não executar nada. Em um clone com Git:

```bash
git add app/Services/NotificacaoService.php config/hemoglovida.php tests/Feature/DoadorNotificacoesTest.php
git commit -m "feat: expoe preferencia de notificacao e campos do alerta"
```

---

### Task 3: Serviço de sincronização alerta → notificações

**Files:**
- Create: `app/Services/AlertasParaDoadoresService.php`
- Create: `tests/Feature/AlertasParaDoadoresTest.php`

**Interfaces:**
- Consumes: `NotificacaoService::deveNotificarDoador(Doador, string): bool` e `criarParaDoador(Doador, string, string, ?string, array): Notificacao`.
- Produces: `AlertasParaDoadoresService::sincronizar(string $tipoEvento, int $eventoId): int` e `remover(int $eventoId): int`.

- [ ] **Step 1: Criar o arquivo de teste**

Run: `php artisan make:test --pest AlertasParaDoadoresTest --no-interaction`

Substitua `tests/Feature/AlertasParaDoadoresTest.php` por:

```php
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
        ->and(array_key_exists('cpf', $dados))->toBeFalse();
});

test('reescreve notificacoes do alerta sem duplicar', function () {
    $centro = Hemocentro::factory()->create();
    $doador = Doador::factory()->create(['tipo_sanguineo' => 'O+']);
    $eventoId = alertaPersistido($centro);
    $servico = app(AlertasParaDoadoresService::class);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1);

    DB::table('evento')->where('id_evento', $eventoId)->update([
        'titulo_evento' => 'Alerta atualizado O+',
        'urgencia' => 'Alta',
    ]);

    expect($servico->sincronizar('Alerta', $eventoId))->toBe(1)
        ->and(Notificacao::query()->where('doador_id', $doador->id)->count())->toBe(1)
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
```

- [ ] **Step 2: Rodar os testes e confirmar que falham**

Run: `php artisan test --compact tests/Feature/AlertasParaDoadoresTest.php`
Expected: FAIL com classe `AlertasParaDoadoresService` inexistente.

- [ ] **Step 3: Implementar o serviço**

Crie `app/Services/AlertasParaDoadoresService.php` com:

```php
<?php

namespace App\Services;

use App\Models\Doador;
use App\Models\Notificacao;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AlertasParaDoadoresService
{
    public function __construct(private NotificacaoService $notificacoes)
    {
    }

    public function sincronizar(string $tipoEvento, int $eventoId): int
    {
        return DB::transaction(function () use ($tipoEvento, $eventoId): int {
            $evento = DB::table('evento')->where('id_evento', $eventoId)->first();

            if ($evento === null || ! Str::startsWith(Str::lower((string) $evento->tipo_evento), 'alerta')) {
                return 0;
            }

            $this->remover($eventoId);

            if ($evento->status_evento !== 'publicado') {
                return 0;
            }

            $tipos = json_decode((string) ($evento->tipos_sanguineos ?: '[]'), true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($tipos) || $tipos === []) {
                return 0;
            }

            $destinatarios = Doador::query()
                ->whereIn('tipo_sanguineo', $tipos)
                ->get()
                ->filter(fn (Doador $doador): bool => $this->notificacoes->deveNotificarDoador($doador, 'pedido_doacao'))
                ->values();

            if ($destinatarios->isEmpty()) {
                return 0;
            }

            $titulo = (string) ($evento->titulo_evento ?? 'Alerta do hemocentro');
            $mensagem = $evento->desc_evento === null ? null : (string) $evento->desc_evento;
            $cidade = (string) ($evento->cidade ?? '');
            $uf = $this->ufParaCidade($cidade);
            $urgencia = match ($evento->urgencia) {
                'Crítica' => 'critico',
                'Alta' => 'urgente',
                default => 'rotina',
            };
            $expiraEm = $this->expiraEm($evento->expiracao_evento);
            $dadosBase = [
                'evento_id' => $eventoId,
                'instituicao' => 'Hemocentro '.$evento->cnes_hem,
                'motivo' => $mensagem ?? $titulo,
                'urgencia' => $urgencia,
                'meta_doadores' => $destinatarios->count(),
                'cidade' => $cidade,
                'uf' => $uf,
                'raio_km' => $evento->raio_km === null ? null : (int) $evento->raio_km,
                'expira_em' => $expiraEm,
            ];

            $criadas = 0;
            foreach ($destinatarios as $doador) {
                $criadas++;
                $this->notificacoes->criarParaDoador(
                    $doador,
                    'pedido_doacao',
                    $titulo,
                    $mensagem,
                    [...$dadosBase, 'tipo_sanguineo' => (string) $doador->tipo_sanguineo, 'doadores_atuais' => $criadas],
                );
            }

            return $criadas;
        });
    }

    public function remover(int $eventoId): int
    {
        return Notificacao::query()->where('dados->evento_id', $eventoId)->delete();
    }

    private function ufParaCidade(string $cidade): ?string
    {
        $uf = config("hemoglovida.cidades.$cidade.uf");

        return is_string($uf) ? $uf : null;
    }

    private function expiraEm(?string $expiracaoEvento): ?string
    {
        if ($expiracaoEvento === null || $expiracaoEvento === '') {
            return null;
        }

        return CarbonImmutable::parse($expiracaoEvento, 'America/Sao_Paulo')
            ->endOfDay()
            ->utc()
            ->toIso8601String();
    }
}
```

- [ ] **Step 4: Rodar os testes do serviço**

Run: `php artisan test --compact tests/Feature/AlertasParaDoadoresTest.php`
Expected: PASS com 4 testes.

- [ ] **Step 5: Commit (quando houver Git)**

Sem Git neste diretório; não executar nada. Em um clone com Git:

```bash
git add app/Services/AlertasParaDoadoresService.php tests/Feature/AlertasParaDoadoresTest.php
git commit -m "feat: sincroniza alertas do hemocentro com pedidos do doador"
```

---

### Task 4: Ligar o serviço ao ciclo de vida do alerta

**Files:**
- Modify: `app/Http/Controllers/HemocentroAlertaController.php:82-156`
- Modify: `tests/Feature/Gestao/Jones_HemocentroAlertasTest.php`

**Interfaces:**
- Consumes: `AlertasParaDoadoresService::sincronizar(string, int): int` e `remover(int): int`.
- Produces: POST/PUT/PATCH/DELETE do painel mantêm `notificacoes` sincronizadas.

- [ ] **Step 1: Escrever os testes que falham**

Adicione ao final de `tests/Feature/Gestao/Jones_HemocentroAlertasTest.php`:

```php
test('publicar alerta pelo painel cria pedido para doador compativel', function () {
    $centro = Hemocentro::factory()->create();
    $doador = Doador::factory()->create(['tipo_sanguineo' => 'O-']);
    $this->actingAs($centro, 'hemocentro');

    $this->post(route('gestao.hemocentro.eventos.store', 'alerta'), jonesDadosFormularioEvento() + [
        'status' => 'publicado',
        'tipos' => ['O-'],
    ])->assertRedirectToRoute('gestao.hemocentro.alertas')->assertSessionHasNoErrors();

    expect(Notificacao::query()->where('doador_id', $doador->id)->count())->toBe(1)
        ->and(Notificacao::query()->sole()->tipo)->toBe('pedido_doacao');
});

test('editar alerta publicado atualiza o pedido sem duplicar', function () {
    $centro = Hemocentro::factory()->create();
    Doador::factory()->create(['tipo_sanguineo' => 'O-']);
    $this->actingAs($centro, 'hemocentro');

    $dados = jonesDadosFormularioEvento() + ['status' => 'publicado', 'tipos' => ['O-']];
    $this->post(route('gestao.hemocentro.eventos.store', 'alerta'), $dados)->assertSessionHasNoErrors();
    $eventoId = DB::table('evento')->sole()->id_evento;

    $dados['titulo'] = 'Alerta revisado';
    $dados['urgencia'] = 'Alta';
    $this->put(route('gestao.hemocentro.eventos.update', ['alerta', $eventoId]), $dados)
        ->assertSessionHasNoErrors();

    expect(Notificacao::query()->count())->toBe(1)
        ->and(Notificacao::query()->sole()->titulo)->toBe('Alerta revisado')
        ->and(Notificacao::query()->sole()->dados['urgencia'])->toBe('urgente');
});

test('pausar excluir e publicar novamente controlam o pedido do doador', function () {
    $centro = Hemocentro::factory()->create();
    Doador::factory()->create(['tipo_sanguineo' => 'O-']);
    $this->actingAs($centro, 'hemocentro');

    $this->post(route('gestao.hemocentro.eventos.store', 'alerta'), jonesDadosFormularioEvento() + [
        'status' => 'publicado',
        'tipos' => ['O-'],
    ])->assertSessionHasNoErrors();
    $eventoId = DB::table('evento')->sole()->id_evento;

    $this->patch(route('gestao.hemocentro.eventos.status', ['alerta', $eventoId]), ['status' => 'pausado'])
        ->assertRedirectToRoute('gestao.hemocentro.alertas');
    expect(Notificacao::query()->count())->toBe(0);

    $this->patch(route('gestao.hemocentro.eventos.status', ['alerta', $eventoId]), ['status' => 'publicado'])
        ->assertRedirectToRoute('gestao.hemocentro.alertas');
    expect(Notificacao::query()->count())->toBe(1);

    $this->delete(route('gestao.hemocentro.eventos.destroy', ['alerta', $eventoId]))
        ->assertRedirectToRoute('gestao.hemocentro.alertas');
    expect(Notificacao::query()->count())->toBe(0)
        ->and(DB::table('evento')->count())->toBe(0);
});

test('publicar campanha pelo painel nao cria pedido de doacao', function () {
    $centro = Hemocentro::factory()->create();
    Doador::factory()->create(['tipo_sanguineo' => 'O-']);
    $this->actingAs($centro, 'hemocentro');

    $this->post(route('gestao.hemocentro.eventos.store', 'campanha'), jonesDadosFormularioEvento() + [
        'status' => 'publicado',
        'tipos' => ['O-'],
    ])->assertSessionHasNoErrors();

    expect(Notificacao::query()->count())->toBe(0);
});
```

Adicione os imports no topo do arquivo:

```php
use App\Models\Doador;
use App\Models\Notificacao;
```

- [ ] **Step 2: Rodar os testes e confirmar que falham**

Run: `php artisan test --compact tests/Feature/Gestao/Jones_HemocentroAlertasTest.php --filter='publicar_alerta_pelo_painel|editar_alerta_publicado|pausar_excluir|publicar_campanha_pelo_painel'`
Expected: FAIL porque o controller ainda não chama o serviço.

- [ ] **Step 3: Injeter o serviço no controller**

Em `app/Http/Controllers/HemocentroAlertaController.php`, adicione:

```php
use App\Services\AlertasParaDoadoresService;
```

Em `store()`, troque a assinatura e o corpo:

```php
public function store(SalvarEventoRequest $request, string $categoria, AlertasParaDoadoresService $alertas): RedirectResponse
{
    $eventoId = DB::transaction(function () use ($request, $categoria): int {
        $id = DB::table('evento')->insertGetId($request->dadosEvento() + [
            'cnes_hem' => $request->user()->cnes_hem,
            'tipo_evento' => ucfirst($categoria),
        ], 'id_evento');
        $this->salvarImagem($request, $id);

        return $id;
    });

    $alertas->sincronizar(ucfirst($categoria), $eventoId);

    return to_route('gestao.hemocentro.alertas')->with('status', 'Evento salvo.');
}
```

Em `update()`, troque a assinatura e adicione a chamada após a transação:

```php
public function update(SalvarEventoRequest $request, string $categoria, int $evento, AlertasParaDoadoresService $alertas): RedirectResponse
{
    $query = $this->evento($request, $categoria, $evento);
    DB::transaction(function () use ($query, $request, $evento): void {
        $event = $query->lockForUpdate()->firstOrFail(['data_hora_evento']);
        $query->update($request->dadosEvento($event->data_hora_evento));
        $this->salvarImagem($request, $evento);
    });

    $alertas->sincronizar(ucfirst($categoria), $evento);

    return to_route('gestao.hemocentro.alertas')->with('status', 'Evento atualizado.');
}
```

Em `status()`, troque a assinatura e adicione a chamada após o update:

```php
public function status(Request $request, string $categoria, int $evento, AlertasParaDoadoresService $alertas): RedirectResponse
{
    $status = $request->validate(['status' => ['required', 'string', 'in:publicado,pausado']])['status'];
    $query = $this->evento($request, $categoria, $evento);
    if ($query->update(['status_evento' => $status]) === 0) {
        abort_unless($query->exists(), 404);
    }

    $alertas->sincronizar(ucfirst($categoria), $evento);

    return to_route('gestao.hemocentro.alertas')->with('status', $status === 'publicado' ? 'Evento publicado.' : 'Evento pausado.');
}
```

Em `destroy()`, troque a assinatura e adicione a remoção após o delete bem-sucedido:

```php
public function destroy(Request $request, string $categoria, int $evento, AlertasParaDoadoresService $alertas): RedirectResponse
{
    $query = $this->evento($request, $categoria, $evento);
    $deletable = clone $query;
    foreach (['agendamento', 'notificacao'] as $table) {
        $deletable->whereNotExists(fn (Builder $linked): Builder => $linked->selectRaw('1')->from($table)
            ->whereColumn($table.'.id_evento', 'evento.id_evento'));
    }
    if ($deletable->delete() === 0) {
        abort_unless($query->exists(), 404);

        return to_route('gestao.hemocentro.alertas')->withErrors(['evento' => 'Este evento possui agendamentos ou notificações vinculados e não pode ser excluído.']);
    }

    $alertas->remover($evento);

    return to_route('gestao.hemocentro.alertas')->with('status', 'Evento excluído.');
}
```

- [ ] **Step 4: Rodar os testes do controller**

Run: `php artisan test --compact tests/Feature/Gestao/Jones_HemocentroAlertasTest.php`
Expected: PASS com os 4 testes novos e os anteriores.

- [ ] **Step 5: Commit (quando houver Git)**

Sem Git neste diretório; não executar nada. Em um clone com Git:

```bash
git add app/Http/Controllers/HemocentroAlertaController.php tests/Feature/Gestao/Jones_HemocentroAlertasTest.php
git commit -m "feat: sincroniza alertas no ciclo de vida do painel"
```

---

### Task 5: Ocultar expiração na API e validação final

**Files:**
- Modify: `app/Http/Controllers/Api/V1/Doador/NotificacaoController.php:17-55`
- Modify: `tests/Feature/DoadorNotificacoesTest.php`
- Modify: `DEBUG-GERAL-HEMOGLOVIDA.md`

**Interfaces:**
- Consumes: `notificacoes.dados->expira_em` no formato ISO-8601 UTC.
- Produces: listagem e contador de não lidas ignoram notificações vencidas.

- [ ] **Step 1: Escrever o teste que falha**

Adicione ao final de `tests/Feature/DoadorNotificacoesTest.php`:

```php
test('notificacoes vencidas nao aparecem na lista nem no contador', function () {
    $doador = doadorAutenticado();

    Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'lida_em' => null,
        'dados' => [
            'tipo_sanguineo' => 'O+',
            'urgencia' => 'critico',
            'cidade' => 'São Paulo',
            'uf' => 'SP',
            'expira_em' => now()->subDay()->toIso8601String(),
        ],
    ]);

    $valida = Notificacao::factory()->for($doador)->create([
        'tipo' => 'pedido_doacao',
        'lida_em' => null,
        'dados' => [
            'tipo_sanguineo' => 'O+',
            'urgencia' => 'urgente',
            'cidade' => 'São Paulo',
            'uf' => 'SP',
            'expira_em' => now()->addDay()->toIso8601String(),
        ],
    ]);

    $resposta = $this->getJson('/api/v1/doador/notificacoes?tipo=pedido_doacao')->assertOk();

    expect($resposta->json('data'))->toHaveCount(1)
        ->and($resposta->json('data.0.id'))->toBe($valida->id);

    $this->getJson('/api/v1/doador/notificacoes/nao-lidas/count')
        ->assertOk()
        ->assertJsonPath('data.nao_lidas', 1);
});
```

- [ ] **Step 2: Rodar o teste e confirmar que falha**

Run: `php artisan test --compact tests/Feature/DoadorNotificacoesTest.php --filter=notificacoes_vencidas_nao_aparecem_na_lista_nem_no_contador`
Expected: FAIL com 2 itens na lista e contador igual a 2.

- [ ] **Step 3: Aplicar o filtro de expiração**

Em `app/Http/Controllers/Api/V1/Doador/NotificacaoController.php`, troque a construção em `index()`:

```php
$consulta = $this->semExpiradas(
    Notificacao::query()->where('doador_id', $doador->getKey()),
);
```

Troque a consulta de `contarNaoLidas()`:

```php
$quantidade = $this->semExpiradas(
    Notificacao::query()->where('doador_id', $request->user('doador')->getKey()),
)->whereNull('lida_em')->count();
```

Adicione o método antes de `aplicarFiltros()`:

```php
/**
 * @param  Builder<Notificacao>  $consulta
 * @return Builder<Notificacao>
 */
private function semExpiradas(Builder $consulta): Builder
{
    return $consulta->where(function (Builder $query): void {
        $query->whereNull('dados->expira_em')
            ->orWhere('dados->expira_em', '>=', now()->toIso8601String());
    });
}
```

- [ ] **Step 4: Rodar os testes de API e do serviço**

Run: `php artisan test --compact tests/Feature/DoadorNotificacoesTest.php tests/Feature/AlertasParaDoadoresTest.php`
Expected: PASS.

- [ ] **Step 5: Atualizar a documentação**

Em `DEBUG-GERAL-HEMOGLOVIDA.md`, registre o novo fluxo com os arquivos alterados, o comportamento de publicar/editar/pausar/excluir/expirar e a contagem real de testes exibida pela validação final. Não altere as pendências antigas já documentadas.

- [ ] **Step 6: Validação final**

Run (nesta ordem):

```bash
vendor/bin/pint --format agent app/Services/AlertasParaDoadoresService.php app/Services/NotificacaoService.php app/Http/Requests/SalvarEventoRequest.php app/Http/Controllers/HemocentroAlertaController.php app/Http/Controllers/Api/V1/Doador/NotificacaoController.php config/hemoglovida.php database/migrations/2026_11_27_231548_add_localizacao_to_evento_table.php tests/Feature/AlertasParaDoadoresTest.php tests/Feature/DoadorNotificacoesTest.php tests/Feature/Gestao/Jones_HemocentroAlertasTest.php
php artisan test --compact
node --test tests/*.mjs
php storage/app/check-hashes.php
```

Expected: Pint sem erros, todos os testes Pest e Node passando, e `OK: 28 entradas congeladas intactas.`

- [ ] **Step 7: Commit (quando houver Git)**

Sem Git neste diretório; não executar nada. Em um clone com Git:

```bash
git add app/Http/Controllers/Api/V1/Doador/NotificacaoController.php tests/Feature/DoadorNotificacoesTest.php DEBUG-GERAL-HEMOGLOVIDA.md
git commit -m "feat: oculta alertas expirados e documenta integracao"
```
