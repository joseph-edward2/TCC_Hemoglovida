# Tarefa 7 - Home Regression, Dashboard Photo, Pending Fixes

> **For agentic workers:** Execute task-by-task with TDD and verification evidence.

**Goal:** Corrigir regressão da home, foto no Dashboard/navbar, pendências de segurança/robustez e revisão geral com evidências.

**Architecture:** Mudanças mínimas e aditivas no back-end compartilhado (SecurityHeaders/config/preflight), correções focadas no front do doador/home, testes Pest/Node provando comportamento. Leaflet 1.9.4 vendorizado localmente.

**Tech Stack:** Laravel 13/PHP 8.4, Pest, Node test runner, Blade/CSS/JS vanilla.

## Global Constraints
- Zona congelada intacta; hashes idênticos; AgendamentoApiTest baseline falha única inalterada.
- Sem deps novas exceto Leaflet autorizado; sem commit/branch/worktree/push/merge.
- `storage/app/check-hashes.php` ao fim de cada fase. Pint `--dirty --format agent`. Sem `innerHTML`, sem dados pessoais em storage.

## Tasks
1. Fase 0: baseline, hashes, leitura, causas raiz.
2. Fase 1: home local/@assetv, Leaflet vendorizado, CSP home self+tiles+ibb, Referrer-Policy home strict-origin-when-cross-origin, testes comportamento.
3. Fase 2: avatar dashboard `data-avatar-doador`, saudação primeiro nome, layout-doador declarativo/robusto, FotoController ETag/304 private,no-cache, conta src seguro, testes.
4. Fase 3: HSTS sem includeSubDomains/prod+secure, GD ausente 503+log+preflight/deploy, EXIF JPEG, remover wrappers data.
5. Fase 4: 3 revisões paralelas, REVISAO-GERAL-DOADOR.md, corrigir altos/médios com teste.
6. Fase 5: verificações, docs, optimize:clear, relatório.

## Status final
- [x] Fase 0: baseline capturado; hashes OK; causas raiz mapeadas.
- [x] Fase 1: home local/@assetv; Leaflet 1.9.4 vendorizado em `public/assets/vendor/leaflet/`; CSP home restrita; Referrer-Policy seletiva.
- [x] Fase 2: dashboard avatar/nome declarativos; layout-doador robusto (MutationObserver 3s/fetch perfil); conta sem `src=""`; foto ETag SHA-256/304 e cache privado.
- [x] Fase 3: HSTS seguro (prod+HTTPS, max-age>=31536000, sem includeSubDomains); GD ausente retorna 503 auditado; Preflight verifica GD; EXIF JPEG saneado; wrappers data removidos.
- [x] Fase 4: 3 revis?es paralelas consolidadas em `docs/REVISAO-GERAL-DOADOR.md`; achados altos/m?dios corrigidos com testes.
- [x] Fase 5: docs/checklists/auditoria/seguran?a/deploy/decis?es/riscos atualizados; Pint/optimize:clear executados.

## Evid?ncias
- `node --test tests/*.mjs` ? 47 pass / 0 fail.
- `php artisan test --compact` ? 164 testes, 163 pass, 1 fail (baseline congelado `AgendamentoApiTest`, status null).
- `php storage/app/check-hashes.php` ? OK: 28 entradas congeladas intactas.
- Robocopy/commits n?o realizados; zona congelada intacta.
