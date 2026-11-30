# Relatório Final de Integração — TCC Hemoglovida

## Escopo e resultado

O projeto unificado está em `D:\Resenhas\Hemoglovida-unificado\Hemoglovida-Unificado`.
O projeto base `D:\Resenhas\Hemoglovida-unificado\Laravel` foi preservado integralmente: nenhum arquivo fonte, rota, migration, view ou teste da base foi removido ou sobrescrito.

Foram integradas as três versões:

- `Laravel` — base canônica do doador, API `api/v1/doador/*`, segurança e zona congelada.
- `TCC_Hemoglovida-Jones` — telas dinâmicas de Hemocentro e o fluxo legado de pedidos do Hospital.
- `TCC_Hemoglovida-Jose` — estoque, triagem, notificações, pedidos, funcionários e autenticação institucional.

Nenhuma dependência Composer ou npm foi adicionada.

## O que foi integrado

### Aplicação

- 12 arquivos de aplicação do Jones, incluindo controllers de Dashboard, Atendimento, Estoque, Alertas, Agendamento, Pedidos e o controller legado de pedidos do Hospital.
- 36 arquivos de aplicação do Jose: enums, middleware, services, models, controllers, requests, resources e o comando `SimularEnvioPedido`.
- Models com nomes conflitantes foram realocados para `App\Models\Gestao\*` (`Hemocentro`, `Evento`, `Agendamento`, `Notificacao`, `Doador`).
- Controllers legados do Jones ficaram em `App\Http\Controllers\Gestao\Jones\*`.
- Factories conflitantes foram realocadas para `Database\Factories\Gestao\*`.
- `App\Rules\Cpf` ganhou o alias estático `isValid()`, usado pelos testes do Jose, sem remover `valido()`.
- `StatusPedido` ganhou `Recusado`; `StatusBolsa` ganhou `EmAnalise`, `Recusada` e `Reservado`, com transições ajustadas para não alterar o fluxo hospitalar existente.

### Banco de dados

- 21 migrations do Jose e 10 migrations do Jones foram adicionadas de forma aditiva.
- O esquema plural da base (`usuarios`, `doadores`, `agendamentos`, `pedidos` etc.) foi mantido; o esquema singular institucional (`doador`, `hemocentro`, `hospital`, `funcionario`, `evento`, `agendamento`, `pedido`, `bolsa_sangue`, `pedido_bolsa`) foi adicionado.
- FKs inválidas das migrations do Jose foram corrigidas para `cnes_hem`/`cnpj_hosp`.
- A migration de triagem do Jones foi ajustada para não recriar tabelas existentes.
- `bolsa_sangue.data_venc_bolsa` passou a aceitar nulo, preservando o fluxo de conclusão de doação do Jones.
- `DatabaseSeeder` continua criando o usuário base e passou a acionar, de forma aditiva, `DoadorDemoSeeder`, `HemocentroLoginSeeder`, `HospitalLoginSeeder`, `DemoDataSeeder` e `HospitalDemoSeeder`.

### Rotas, autenticação e autorização

- Rotas base mantidas com os mesmos nomes (`home`, `usuario.*`, `hemocentro.*`, `hospital.*`).
- Rotas institucionais passaram a usar prefixo `gestao.hemocentro.*` e `gestao.hospital.*`.
- Fluxos legados do Jones em `gestao.hospital.legado.*`.
- Guards adicionados em `config/auth.php`: `hemocentro`, `hospital` e `funcionario`, apontando para os models corretos.
- Aliases de middleware adicionados em `bootstrap/app.php`: `cadastro-funcionario` e `gerenciar-funcionarios`.
- Gates e variáveis compartilhadas de view em `AppServiceProvider` foram mesclados com os existentes, sem remover rate limiters nem diretivas da base.
- `Route::bind('pedido')` e `Route::bind('bolsa')` passaram a ser condicionais: escopo por hospital nas rotas `hospital/*`, e conversão simples fora delas, para não quebrar os pedidos do Hemocentro.

### Views e assets

- 27 views Blade institucionais em `resources/views/gestao/**`.
- 67 arquivos de CSS/JS em `public/css/gestao/**` e `public/js/gestao/**`, com caminhos reescritos para `asset()`.
- Conflitos de nome foram preservados com sufixos: `_jones` para telas do Jones e `_jose` para telas do Jose.
- Nenhuma view ou asset original da base foi alterado.

## Decisões para conflitos e incompatibilidades

| Conflito | Decisão |
| --- | --- |
| Ids e nomes de tabelas diferentes entre base, Jones e Jose | Manter o esquema plural da base e adicionar o esquema singular institucional; mapper explícito nos models institucionais. |
| Mesmo nome de model (`Hemocentro`, `Evento`, `Agendamento`, ...) | Namespace `App\Models\Gestao\*` para os modelos institucionais. |
| Mesmo nome de rota (`hemocentro.*`, `hospital.*`) | Prefixo `gestao.` para todas as rotas institucionais. |
| Mesma view para fluxos diferentes | Sufixo `_jones` / `_jose`; arquivos da base intactos. |
| `bolsa_sangue` exigia vencimento, mas o Jones não informava | Coluna `data_venc_bolsa` tornada anulável; registros legados continuam recebendo vencimento calculado. |
| `StatusBolsa::Recusada` adicionado para triagem | Removido das transições de `Disponivel` para não introduzir nova opção no estoque do Hospital. |
| Controller de agendamento da API retornava `status` nulo na resposta | `refresh()` adicionado após a criação; o banco já aplicava o default `agendado`. |
| CSP da home não continha `https://i.ibb.co`, embora a logo herdada dependa dela | Domínio adicionado apenas ao `csp_home`, conforme decisão já registrada em `docs/DECISOES.md`. |
| Preflight não exibia `BLOQUEADOR EXTERNO` quando a rota estava protegida | Mensagem `OK: BLOQUEADOR EXTERNO ...` passou a ser exibida também no caso protegido, sem enfraquecer a rota. |
| Regex do teste da senha demo era gananciosa e capturava só o trecho após um `:` gerado aleatoriamente na senha | Tornada não gananciosa (`.*?:`), preservando a senha inteira na verificação. |
| Controller legado de pedidos esperava `int`, mas o binding institucional devolve model | Assinatura ajustada para `Pedido $pedido`. |
| Views institucionais compartilham `nomeExibido`/`fotoPerfil` como closures | Chamada explícita das closures no dashboard do Hemocentro. |

## Onde cada fluxo institucional ficou

### Hemocentro (Jones + Jose)

- Login: `gestao.hemocentro.login` / `Hem_Login.blade.php`.
- Dashboard: `gestao.hemocentro.inicio` → `HemocentroDashboardController` → `gestao.hemocentro.Hem_Tela_Inicial`.
- Atendimento: `gestao.hemocentro.atendimento`.
- Estoque: `gestao.hemocentro.estoque`.
- Agendamento: `gestao.hemocentro.agendamento`.
- Alertas/eventos: `gestao.hemocentro.alertas`, `gestao.hemocentro.eventos.*`, `gestao.hemocentro.eventos.imagem`.
- Pedidos e bolsas: `gestao.hemocentro.pedidos.*`.
- Triagem: `gestao.hemocentro.triagem.*`.
- Funcionários: `gestao.hemocentro.cadastro-funcionario` e `gestao.hemocentro.funcionarios.*`.

### Hospital (Jose + Jones)

- Login: `gestao.hospital.login`.
- Estoque e resumo: `gestao.hospital.estoque.*`.
- Pedidos (Jose): `gestao.hospital.pedidos.*`.
- Pedidos legados (Jones): `gestao.hospital.legado.pedidos.*`, view `gestao.hospital.Hospital_pedidos_jones`.
- Funcionários: `gestao.hospital.cadastro-funcionario` e `gestao.hospital.funcionarios.*`.

### Doador (base)

- Permanece em `routes/api.php` (`api/v1/doador/*`) e nas views públicas/`usuario/**` originais.
- Nenhuma rota institucional foi adicionada à API do doador.

## Validação executada

Comandos executados no projeto unificado:

```bash
composer dump-autoload --no-interaction
php artisan route:list --except-vendor
php artisan migrate:fresh --seed --force
vendor/bin/pint --format agent
php artisan test --compact
```

Resultado final:

- Autoload gerado sem erros.
- `route:list` carregou sem erros.
- `migrate:fresh --seed --force` concluiu todas as migrations e seeders.
- Pint executado sem pendências.
- Suíte completa: **326 testes, 326 aprovados, 1.978 assertions**.

### Testes institucionais

Foram adaptados 21 arquivos de teste em `tests/Feature/Gestao/**` e `tests/Unit/Gestao/**`, cobrindo login, dashboard, atendimento, estoque, agendamento, pedidos, alertas, triagem, cadastro/gerenciamento de funcionários, regras de CPF e requisições. Testes triviais ou duplicados da base não foram copiados.

Três falhas pré-existentes da base também foram corrigidas no projeto unificado:

1. `AgendamentoApiTest`: resposta da API com `status` nulo após criação.
2. `SegurancaProducaoTest`: CSP da home sem `https://i.ibb.co`.
3. `SegurancaProducaoTest`: preflight sem a linha `BLOQUEADOR EXTERNO`.
4. `DoadorNotificacoesTest`: falha intermitente quando a senha aleatória continha `:`, corrigida na extração da saída do seeder.

## Limitações conhecidas / próximos passos

- As telas institucionais e as telas estáticas da base continuam acessíveis em rotas distintas. Unificar os menus em uma única navegação é uma decisão de produto, não uma exigência de compatibilidade.
- A suíte institucional cobre os fluxos principais; testes de casos extremos específicos de cada TCC podem ser acrescentados incrementalmente.
- A versão consolidada deve ser usada a partir da raiz de `Hemoglovida-Unificado`; não a partir da cópia aninhada `Laravel/` presente no diretório de trabalho.
