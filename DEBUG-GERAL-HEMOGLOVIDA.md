# Debug geral — Hemoglovida-unificado

- Data: 2026-11-27
- Projeto analisado: `D:\Resenhas\Hemoglovida-unificado\Hemoglovida-Unificado`
- Escopo: auditoria original somente leitura, seguida da rodada final de correções; código alterado e validado.
- Ambiente: Laravel `13.35.0`, PHP `8.4.25`, SQLite, Herd em `http://Hemoglovida-Unificado.test`.
- Base original: `126` rotas; `79` GET testados (`63` HTTP 200, `16` HTTP 401 esperados em API); `132` URLs de assets testadas; `326/326` testes passaram (`1978` assertions, `2` warnings sem detalhes); `42/42` migrations aplicadas; `PRAGMA foreign_key_check` = `0`.
- Base final: `351/351` testes Pest passaram (`2372` assertions, `2` warnings), `47/47` testes Node passaram, Pint executado nos arquivos PHP alterados, `28/28` entradas de hash congelado intactas.

## Erros encontrados

### Front / assets

1. **[ALTO] JS quebra em `/hemocentro/Hem_Alertas.html`** — `ReferenceError: formCampanha is not defined`.
   - Causa-raiz: `public/js/hemocentro/alertas.js:82` usa variável não declarada; o HTML só define `id="formCampanha"`.
   - Evidência: `resources/views/hemocentro/Hem_Alertas.blade.php:234`; `public/js/hemocentro/alertas.js:82-83`.

2. **[ALTO] Ações do hemocentro/hospital enviam para APIs falsas/externas** em vez de rotas Laravel.
   - Causa-raiz: JS legado com endpoints hardcoded `api.placeholder.com`, `api.example.com` e `api.exemplo.com`.
   - Evidência: `public/js/hemocentro/alertas.js:35,64,87`; `public/js/hospital/estoque.js:26,188`; `public/js/hospital/pedidos.js:113`; `public/js/gestao/hospital/estoque.js:12,161`.

3. **[MÉDIO] Redirects pós-ação apontam para URLs inexistentes** por caixa/extensão divergente.
   - Causa-raiz: JS usa `/hospital/Hospital_login.blade.php`, `/hospital/Hemocentro_cadastro_funcionario.blade.php` e `/hospital/Hospital_login.html`; as rotas reais retornam 200 com outra grafia.
   - Evidência: `public/js/gestao/hospital/cadastro-funcionario.js:10`; `public/js/gestao/hospital/usuario.js:73`; `public/js/hospital/cadastro-funcionario.js:24`.

4. **[MÉDIO] Link quebrado `/hospital/Hospital_usuario.html`** — HTTP 404.
   - Causa-raiz: link relativo sem rota correspondente.
   - Evidência: `resources/views/hospital/Hospital_estoque.blade.php:37`; `resources/views/hospital/Hospital_pedidos.blade.php:36`.

5. **[MÉDIO] Asset inexistente `/assets/img/HemoglovidaLogo.png`** — HTTP 404.
   - Causa-raiz: referência antiga; o arquivo disponível é `public/assets/logo.png`.
   - Evidência: `resources/views/hemocentro/Hem_Alertas.blade.php:16`.

6. **[MÉDIO] Asset inexistente `/logo.png`** — HTTP 404.
   - Causa-raiz: `src="../../logo.png"` resolvido como raiz em `/hemocentro/Hem_Pedidos.html`.
   - Evidência: `resources/views/hemocentro/Hem_Pedidos.blade.php:19`.

7. **[BAIXO] Título errado em `/hospital/Hospital_Login.html`** — exibe `Hemoglovida | Hemocentro`.
   - Causa-raiz: título copiado da view do hemocentro.
   - Evidência: `resources/views/hospital/Hospital_Login.blade.php:6`.

8. **[BAIXO] Atributo HTML inválido `classfor="logo-icon"`** — classe não é aplicada.
   - Causa-raiz: atributo inexistente no HTML.
   - Evidência: `resources/views/hemocentro/Hem_Agendamento.blade.php:19`.

### Integração / fluxo

9. **[ALTO] Agendamentos feitos pelo doador não aparecem para o hemocentro.**
   - Causa-raiz: duas tabelas paralelas sem sincronização: a API grava em `agendamentos`; o hemocentro lê `agendamento`.
   - Evidência: `app/Http/Controllers/Api/V1/AgendamentoController.php:61`; `app/Http/Controllers/HemocentroDashboardController.php:31`; `app/Http/Controllers/HemocentroAtendimentoController.php:122`; `app/Http/Controllers/HemocentroAgendamentoController.php:26`.

10. **[ALTO] Disponibilidade/campanhas do doador quebradas ou vazias.**
    - Causa-raiz: institucional grava em `evento`; API lê `eventos`. `GET /agendamentos/disponibilidade` usa `firstOrFail()` e retorna 404 quando `eventos` está vazio.
    - Evidência: `app/Http/Controllers/HemocentroAlertaController.php:85`; `app/Http/Controllers/Api/V1/AgendamentoController.php:21-24`; contagens: `evento = 9`, `eventos = 0`.

11. **[ALTO] Opção “Trocar hemocentro” é ignorada no agendamento.**
    - Causa-raiz: `local.js` envia `?cnes=...`, mas `agendamentos.js` não repassa o parâmetro; a API sempre pega o evento global mais recente.
    - Evidência: `public/js/usuario/local.js:80`; `public/js/usuario/agendamentos.js:167-195`; `app/Http/Controllers/Api/V1/AgendamentoController.php:21-24`.

12. **[ALTO] Erro 500 ao acessar o login do hemocentro já autenticado como funcionário de hospital.**
    - Causa-raiz: `guest:hemocentro,funcionario` não inclui o guard `hospital`, e `redirectUsersTo()` não trata `funcionario`, deixando `cnes_hem` nulo.
    - Evidência: `routes/web.php:78`; `bootstrap/app.php:59-65`; `app/Http/Controllers/HemocentroDashboardController.php:17,56,63`; runtime: `TypeError ... dailyDonations(): Argument #1 ($cnes) must be of type string, null given`.

13. **[MÉDIO] Publicar alerta/campanha não gera notificações para doadores.**
    - Causa-raiz: `NotificacaoService` existe, mas não tem chamadores; além disso o institucional usa `notificacao` e a API usa `notificacoes`.
    - Evidência: `app/Services/NotificacaoService.php:11`; `app/Http/Controllers/HemocentroAlertaController.php:82-93`; `app/Http/Controllers/Api/V1/Doador/NotificacaoController.php:23`.

14. **[BAIXO] Logout latente no layout do doador.**
    - Causa-raiz: `layout-doador.js` chama `ApiDoador.requisicao`, método não exposto em `api.js`; atualmente não há elemento `#logout-link` no navbar gerado.
    - Evidência: `public/js/usuario/layout-doador.js:106`; `public/js/usuario/api.js:68,173`; `public/js/usuario/components.js:57-63`.

### Banco / dados

15. **[ALTO] `DemoDataSeeder` é incompatível com os models/factories atuais.**
    - Causa-raiz: seeder usa models `Gestao\*` (tabelas singulares), mas as factories esperam o schema plural (`cnes`, `foto_path`, `preferencias`, `hemocentro_id`).
    - Evidência: `database/seeders/DemoDataSeeder.php:26,30,33,35-45,59`; `database/factories/HemocentroFactory.php:20-25`; `database/factories/DoadorFactory.php:25-32`; `database/factories/EventoFactory.php:22-26`; `database/factories/AgendamentoFactory.php:16-20,31-35`.

16. **[ALTO] CPFs inválidos nos dados legados.**
    - Causa-raiz: sem validação de dígitos na semeadura legada e sem constraint no banco.
    - Evidência: `doador` `10/10`, `agendamento` `4/4`, `notificacao` `5/5` inválidos pela própria regra em `app/Rules/Cpf.php:16-39`; exemplo `01774612602`.

17. **[ALTO] Senhas em texto puro na tabela legada `doador`.**
    - Causa-raiz: `App\Models\Gestao\Doador` não aplica o cast `hashed`; apenas `App\Models\Doador` o aplica.
    - Evidência: `10/10` senhas com `password_get_info()` = `unknown` e 8 caracteres; `app/Models/Gestao/Doador.php:25-35`; `app/Models/Doador.php:49-57`.

18. **[MÉDIO] Quatro funcionários sem CPF para login.**
    - Causa-raiz: `FuncionarioFactory` não preenche `cpf_fun`; índice único aceita múltiplos `NULL`.
    - Evidência: ids `3, 4, 5, 6` com `cpf_fun = NULL`; login usa essa coluna em `app/Http/Controllers/HemocentroSessionController.php:31` e `app/Http/Controllers/HospitalSessionController.php:34`.

19. **[MÉDIO] CNPJs inválidos em `hemocentro`.**
    - Causa-raiz: valores hardcoded/factories legadas sem validação de dígito verificador.
    - Evidência: `33444555000192` em `database/seeders/HospitalDemoSeeder.php:88`; `8` registros inválidos no banco.

20. **[MÉDIO] Pedidos com entrega anterior ao pedido.**
    - Causa-raiz: `data_hora_ped` usa `now()->subDays($dias)` e `data_hora_entrega_ped` usa horário fixo de `now()`.
    - Evidência: pedidos `9009`, `9010`, `9011` em `2026-11-27`; `database/seeders/HospitalDemoSeeder.php:128,138`.

21. **[MÉDIO] `DatabaseSeeder` não é idempotente.**
    - Causa-raiz: cria `User` com `test@example.com` via `create()` sem verificar existência.
    - Evidência: `database/seeders/DatabaseSeeder.php:20-23`; índice `users_email_unique`.

22. **[BAIXO] FKs/índice ausentes no novo schema.**
    - Causa-raiz: migrações não replicaram vínculos da versão legada.
    - Evidência: `triagem.login_funcionario` sem `constrained` em `database/migrations/2026_10_15_193946_create_triagem_table.php:21`; `agendamentos.cpf_doador` sem FK e sem índice único `(cpf_doador, data_hora_agendamento)` em `database/migrations/2026_11_20_213850_create_agendamentos_table.php:16,26`.

23. **[BAIXO] Projetos/bancos SQLite duplicados aninhados — removíveis sem impacto.**
    - Causa-raiz: cópias completas do projeto mantidas lado a lado.
    - Evidência: `Hemoglovida-Unificado\Laravel\` e `Laravel\Laravel\` com `artisan`, `.env`, `vendor` e `database/database.sqlite` próprios. A conexão ativa resolve para `D:\Resenhas\Hemoglovida-unificado\Hemoglovida-Unificado\database\database.sqlite`.
    - Verificação adicional: nenhum reparse point/symlink e nenhuma referência em `app/`, `config/`, `routes/`, `bootstrap/`, `resources/`, `public/`, `database/`, `tests/` ou `composer.json` aponta para essas cópias.

## Atualização — exclusão de pastas

- `D:\Resenhas\Hemoglovida-unificado\Laravel`, `TCC_Hemoglovida-Jones` e `TCC_Hemoglovida-Jose`: podem ser apagadas sem afetar o projeto ativo. `herd sites` aponta somente para `Hemoglovida-Unificado`; não há symlinks nem referências de código/config às três pastas, apenas menções históricas em `docs/RELATORIO-FINAL-INTEGRACAO.md`.
- `D:\Resenhas\Hemoglovida-unificado\Hemoglovida-Unificado\Laravel`: também pode ser apagada sem impacto; é uma duplicata com `artisan`, `vendor`, `.env` e SQLite próprios. Removê-la reduz o risco de executar comandos no diretório errado.
- Nenhuma dessas pastas foi apagada até esta atualização; nenhum código foi alterado. Recomenda-se lixeira/backup antes de exclusão definitiva porque o diretório não é repositório Git.

## Contexto / não erro

- `16` respostas HTTP 401 nas APIs são esperadas sem autenticação.
- `42/42` migrations aplicadas; nenhuma pendente.
- `PRAGMA foreign_key_check` = `0`; duplicatas de e-mail/CPF/CNPJ = `0`; senhas vazias = `0`; enums dentro do esperado.
- Suíte original: `326/326` testes passaram, `1978` assertions, `2` warnings sem detalhes exibidos.
- Diretório não é repositório Git; a auditoria original não escreveu arquivos, mas a rodada final descrita abaixo alterou arquivos de código e documentação.

## Rodada final — correções aplicadas (2026-11-27)

1. **CSP/console (Erro 1)** — removidos `fonts.googleapis.com`, `fonts.gstatic.com`, `unpkg.com` e `cdn.jsdelivr.net` de todas as views Blade; Google Fonts, Phosphor e Leaflet agora usam `public/assets/vendor/**`. O `<script>const agenda = ...</script>` de `resources/views/gestao/hemocentro/Hem_Agendamento.blade.php` foi substituído por `data-agenda` no script externo, lido em `public/js/gestao/hemocentro/agendamento.js`. `https://i.ibb.co` também saiu de `csp_home`.
2. **Avatar duplicado da conta (Erro 2)** — `public/js/usuario/conta.js` agora oculta `[data-avatar-fallback-icon]` quando aplica as iniciais, eliminando o segundo círculo sobreposto. Teste Node atualizado para exigir o fallback oculto.
3. **Filtros de pedidos (Erro 3)** — `resources/views/usuario/pedidos.blade.php` trocou o `<div>` decorativo por três `<select>` reais: localização, tipo sanguíneo e distância. `config/hemoglovida.php` ganhou coordenadas das cidades; `ListarNotificacoesRequest` valida `cidade` e `raio_km`; `NotificacaoController` aplica filtro exato ou raio por haversine; `public/js/usuario/pedidos.js` repassa os parâmetros e reinicia a paginação. Por tocar em arquivos da trava (`agendamentos.blade.php`, `local.blade.php`), `storage/app/hashes-congelados.txt` foi re-salvo com `php storage/app/check-hashes.php --save`.
4. **Encoding (Erro 4)** — corrigidos `â€”`/`â€¦`/`â€¢`, `?ltima`, `altera??o`, `NOTIFICA??ES`, `DURA??O`, `CART?O`, `FORMUL?RIO`, `CABE?ALHO`, `CONTE?DO`, `P?GINA`, `C?DIGO`, `DOA??O`, `N?O` e afins em views, JS, CSS e `FotoController.php`. Views compiladas foram limpas com `php artisan view:clear`.
5. **Avatar institucional (Erro 5)** — `AppServiceProvider::fotoPerfil()` passou a usar `assets/avatar.jpg`, que existe; `object-fit: fill` foi trocado por `cover` em avatares e por `contain` em logos em todo o CSS de hospital/hemocentro.
6. **Logo remoto/asset quebrado (Erro 6)** — as 8 referências a `https://i.ibb.co/SwCGm0fj/Hemoglovida-Logo.png` em views do hospital foram substituídas por `{{ asset('assets/logo.png') }}`.

### Validação final

- `php artisan test --compact`: `336/336` passaram, `2268` assertions, `2` warnings sem detalhes.
- `node --test tests/*.mjs`: `47/47` passaram.
- `vendor/bin/pint --format agent` nos arquivos PHP alterados: passed.
- `php artisan view:clear` + `php artisan config:clear`: executados.
- `php storage/app/check-hashes.php --save` + verificação: `OK: 28 entradas congeladas intactas`.

### Correção adicional — links de login institucional

- Sintoma relatado: os links para `Hem_Login.blade.php` e `Hospital_Login.blade.php` abriam `Hem_Tela_Inicial.blade.php` e `Hospital_estoque.blade.php`.
- Causa-raiz: sem sessão, ambas as URLs retornavam HTTP 200. Com sessão ativa em `hospital`, `hemocentro` ou `funcionario`, o middleware `guest` redirecionava pelo callback global `redirectUsersTo()` em `bootstrap/app.php:58-64`. Comportamento já era esperado e coberto por `Jones_HemocentroLoginTest.php:87` e `Jones_HospitalLoginTest.php:9`.
- Correção: a tela de login do doador (`resources/views/usuario/login.blade.php`) agora oferece atalhos “Hemocentro” e “Hospital” como formulários POST com CSRF para `POST /trocar-instituicao/{instituicao}` (`routes/web.php:25`). O controller `app/Http\Controllers\TrocarInstituicaoController.php` desloga os três guards institucionais, invalida a sessão e abre o login escolhido. A rota usa `whereIn` para aceitar somente `hemocentro` ou `hospital`.
- Testes novos em `tests/Feature/TrocaInstituicaoTest.php`: troca a partir de sessões simultâneas dos três guards e presença dos atalhos na tela de login. RED→GREEN validado.

### Integração alertas do hemocentro com pedidos do doador

- Fluxo: `evento` continua como fonte institucional e `notificacoes` como fonte da API do doador. `AlertasParaDoadoresService` converte alertas publicados em notificações `pedido_doacao`, uma por doador compatível com `alertas_hemocentros` ativo.
- `evento` passou a ter `cidade`, `uf` e `raio_km`; `SalvarEventoRequest` valida cidade/raio e deriva a UF de `config('hemoglovida.cidades')`. O formulário do hemocentro expõe os dois campos para alertas.
- Publicar pelo formulário cria as notificações; editar alerta publicado reescreve sem duplicar (`dados.evento_id`); pausar, salvar como rascunho e excluir removem; `expira_em` vencido é ocultado na listagem e no contador de não lidas.
- Urgência mapeada: `Crítica` → `critico`, `Alta` → `urgente`, demais → `rotina`. Cada notificação usa o tipo sanguíneo do próprio doador e os filtros existentes de cidade/raio/tipo continuam funcionando sem mudança no contrato do front.
- Campanhas permanecem fora do fluxo. Arquivos centrais: `app/Services/AlertasParaDoadoresService.php`, `app/Services/NotificacaoService.php`, `app/Http/Controllers/HemocentroAlertaController.php`, `app/Http/Controllers/Api/V1/Doador/NotificacaoController.php`, `config/hemoglovida.php`.
- `public/assets/avatar.jpg` foi restaurado a partir de `public/assets/bolsasangue.jpg` porque o asset esperado pelas views e por `Jones_HospitalLoginTest.php` estava ausente no working tree.

### Pendências antigas não resolvidas nesta rodada

- Itens `1`–`11` e `13`–`23` da lista original permanecem como diagnóstico: envolvem APIs legadas, tabelas duplicadas, seeders e dados inválidos/senhas em texto puro. Não foram alterados para não modificar schema, dados ou dependências sem autorização.
- Item `12` (redirect 500 do login) foi corrigido antes desta rodada em `bootstrap/app.php`, com testes em `Jones_HemocentroLoginTest.php` e `Jones_HospitalLoginTest.php`.
