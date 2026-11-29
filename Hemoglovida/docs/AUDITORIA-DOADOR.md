# Auditoria final do módulo do doador

Data: 2026-11-25.

## Evidências

- Baseline Fase 0: `php storage/app/check-hashes.php` → `OK: 28 entradas congeladas intactas.`; `php artisan test --compact` → 123 aprovados e 1 falha pré-existente; `node --test tests/*.mjs` → 27 aprovados.
- Estado final: `php artisan test --compact` → 158 testes, 157 aprovados, 919 assertions e 1 falha pré-existente (`AgendamentoApiTest`); `node --test tests/*.mjs` → 47 aprovados; `php storage/app/check-hashes.php` → `OK: 28 entradas congeladas intactas.`
- PHP 8.4.25; Laravel 13.35.0; Pest 5.3.2.
- A única falha restante é `AgendamentoApiTest::creates an appointment with a future available time` (`Failed asserting that null is identical to 'agendado'.`), causada pela zona congelada; o teste não foi alterado.

## Resultado por item

| Item | Status final | Evidência |
|---|---|---|
| A1 — QR | CORRIGIDO | Token opaco de 40 caracteres, hash em cache com TTL e invalidação do anterior; renderização local em canvas; geração registrada em `QrController::gerar()` sem token. Coberto por `DoadorCadernetaTest.php`, `FluxosDoadorJs.test.mjs` e `AuditoriaSegurancaDoadorTest.php`. |
| A2 — Pedidos | OK | Consulta somente a `notificacoes?tipo=pedido_doacao`, lista branca em `config/hemoglovida.php`, `meta_resumo` e paginação incremental. |
| A3 — Dashboard | CORRIGIDO | Contrato completo em `DashboardController`/`DashboardResource`; `with('hemocentro')` evita N+1; campanhas e alertas limitados; sem dados fixos de demonstração. |
| A4 — Conta | CORRIGIDO | `atualizarAvatar()` agora controla a visibilidade de "Remover foto" conforme `tem_foto`; teste Node cobre os estados com e sem foto. Perfil, senha, foto e exportação cobertos por `DoadorContaTest.php`. |
| A5 — Cadastro/login/recuperação | CORRIGIDO | Todas as páginas editáveis usam `@assetv`; `cadastro.js` redireciona para `login.html?cadastro=ok` e a mensagem é exibida; fluxos cobertos por `DoadorAutenticacaoTest.php`. |
| A6 — Assets/termos/seeder | CORRIGIDO | Inter e Phosphor vendorizados em `public/assets/vendor/` para as páginas do doador; termos e privacidade têm conteúdo e CSS local; seeder recusa produção e gera senha nova por execução. A home pública ainda usa Leaflet/Google Fonts/Phosphor por CDN e recebe CSP própria; as views congeladas mantêm suas referências externas. |
| A7 — Notificações | CORRIGIDO | Filtros, críticos primeiro, lista branca e `meta_resumo` documentados; limpeza diária de notificações com retenção padrão de 90 dias (`HEMOGLOVIDA_NOTIFICACOES_RETENCAO_DIAS`). |
| A8 — Segurança | CORRIGIDO | Cabeçalhos completos em todas as páginas HTML, HSTS opcional, CSP fixa em `config/hemoglovida.php` (sem override por env), CSP separada para a home, CSP `default-src 'none'` para JSON, proxies/hosts confiáveis, páginas de erro, `robots.txt`, saneamento do log de segurança, trilha de auditoria nos controllers e preflight com bloqueador externo da API congelada. |
| A9 — Documentação | CORRIGIDO | `DEPLOY.md`, `PRONTO-PARA-DEPLOY.md`, `CHECKLIST-MANUAL.md`, `API-DOADOR.md`, `SEGURANCA-DOADOR.md`, `DECISOES.md`, `RISCOS-CONHECIDOS.md`, este relatório e README do projeto revisados. |

## Limites

- A zona congelada permanece intacta; a trava cobre 25 arquivos e 3 linhas de rota.
- Não há navegador neste ambiente: o comportamento visual exige o checklist manual.
- `APP_LOCALE`, `config/app.php` (timezone `UTC`) e `lang/` não foram alterados.
- A API `/api/v1/agendamentos` continua sem autenticação; o preflight emite `BLOQUEADOR EXTERNO` e o deploy depende de correção fora da zona congelada.

## Tarefa 7 (2026-11-25)

- Revis?o geral consolidada: `docs/REVISAO-GERAL-DOADOR.md` (3 revis?es paralelas: seguran?a, front-end, testes/zona congelada).
- Corre??es aplicadas: CSP home/local assets, Referrer-Policy seletiva, HSTS seguro, foto ETag/304 + 503 GD auditado, dashboard avatar/nome declarativos, remo??o de `src=""`, testes Node/Pest atualizados.
- Evid?ncias: `node --test tests/*.mjs` 47/47; `php artisan test --compact` 162, 161 pass, 1 fail baseline `AgendamentoApiTest`; hashes congelados OK.
