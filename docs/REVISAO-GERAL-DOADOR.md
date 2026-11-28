# Revis?o Geral - Doador (Tarefa 7)

Data: 2026-11-25. Revis?es independentes: seguran?a/robustez, front-end/dashboard/home, testes/zona congelada.

## Seguran?a / Robustez

### High
- Nenhum.

### Medium
- **HSTS max-age enfraquec?vel por env** ? `config/hemoglovida.php:18`, `app/Http/Middleware/SecurityHeaders.php:30-32`: `HEMOGLOVIDA_HSTS_MAX_AGE` sem piso pode emitir `max-age=0`. **Fix:** aplicar piso `max(31536000, (int) ...)` na configura??o/uso e cobrir com teste.
- **CSP n?o-home permite host externo de imagem** ? `config/hemoglovida.php` (`csp_html` inclui `https://i.ibb.co`). **Fix:** remover host externo da CSP n?o-home se n?o houver uso leg?timo e adicionar asser??o negativa.
- **Verifica??o GD incompleta para WebP** ? `SanitizarImagemPerfil`/`Preflight` checam `extension_loaded('gd')`, mas falhas em `imagecreatefromwebp/imagewebp` podem escapar do caminho 503 auditado. **Fix:** validar fun??es por formato e retornar 503 auditado; preflight opcionalmente checa suporte WebP.
- **Preflight n?o bloqueia por avisos de agendamentos** ? `Preflight.php`: `BLOQUEADOR EXTERNO` s? emite warning e inspeciona primeira rota. **Fix:** tornar bloqueador expl?cito/falha conforme pol?tica de deploy, ou documentar claramente; evitar falso verde.

### Low
- CSP home inclui `data:` em `img-src`; avaliar necessidade real.
- EXIF orienta??o parcial (3/6/8) e teste n?o valida rota??o real.
- ETag/304 usa metadados simples e compara??o exata de `If-None-Match`.
- Upload de foto n?o ? transacional entre storage e banco.
- Cobertura faltando para auditoria no 503 GD e casos HSTS negativos.

## Front-end / Dashboard / Home

### High
- **Dashboard n?o usa hooks declarativos exigidos** ? `resources/views/usuario/dashboard.blade.php`: falta `data-avatar-doador`, `data-avatar-fallback-icon`, `data-nome-doador` com "Bem vindo, <span...>doador</span>"; `dashboard.js` substitui o par?grafo inteiro. **Fix:** aplicar markup declarativo, atualizar somente span e manter CSS compat?vel.
- **Conta com `src=""` em imagem** ? `resources/views/usuario/conta.blade.php:29`. **Fix:** remover `src` vazio e usar placeholder/fallback seguro.
- **Mojibake em strings vis?veis** ? `layout-doador.js`, `conta.js`, `caderneta.js`, views do doador/home. **Fix:** corrigir textos para UTF-8 correto e cobrir por teste.

### Medium
- **Testes JS n?o exercitam MutationObserver/selector combinado** ? `FluxosDoadorJs.test.mjs` n?o cobre caminho declarativo com `MutationObserver` 3s e fetch sem navbar. **Fix:** adicionar stub de MutationObserver e asser??es.
- **Contrato Leaflet/local asset pouco coberto no teste Node** ? `AssetsVendorizados.test.mjs` n?o valida presen?a/refer?ncia dos arquivos Leaflet. **Fix:** incluir `public/assets/vendor/leaflet/*` e refer?ncias em `index.blade.php`.

## Testes / Zona Congelada

### High
- **MutationObserver 3s/fetch sem navbar sem cobertura** ? `layout-doador.js` implementa, teste n?o exercita. **Fix:** stub MutationObserver e timeout; afirmar fetch `/perfil` e desconex?o ap?s 3s.
- **Corre??o de orienta??o EXIF n?o exercitada** ? teste usa orienta??o 1; sanitizador trata 3/6/8. **Fix:** fixture EXIF com orienta??o 6/8 e asser??o de dimens?es; tratar aus?ncia de `exif_read_data` explicitamente.

### Medium
- **Dashboard avatar/nome testado com DOM sint?tico** ? n?o prova markup real. **Fix:** alinhar teste/markup declarativo.
- **503 GD usa flag de teste** ? cobre comportamento, mas contorna caminho real de GD ausente. **Fix:** manter flag como seam controlada e/ou mockar sanitizador lan?ando RuntimeException.
- **Isolamento de foto entre doadores n?o afirmado**. **Fix:** segundo doador recebe 404.
- **Navbar congelada Unsplash n?o protegida por teste em p?ginas app**. **Fix:** asser??o de que avatar final n?o usa unsplash.

### Low
- Asser??es de vers?o `?v=` fracas; checks de ?cones/linhas de rota podem ser mais estritos.

## A??es aplicadas nesta rodada
- Criado este relat?rio consolidado.
- Corre??es de alto/m?dio priorizadas ser?o aplicadas com testes e registradas abaixo.

## A??es aplicadas
- CSP home local/sem CDNs; Referrer-Policy seletiva; HSTS com piso 31536000, sem includeSubDomains; CSP JSON/API default-src 'none'.
- Foto: ETag/304, private/no-cache, 503 auditado quando GD indispon?vel, preflight GD.
- Dashboard: markup declarativo avatar/nome, `layout-doador.js` robusto com MutationObserver 3s e fetch de perfil; `conta` sem `src=""`.
- Testes Pest/Node atualizados; docs de checklist/auditoria/seguran?a/deploy/decis?es/riscos atualizados.

## Status final
- Zona congelada: `php storage/app/check-hashes.php` ? OK: 28 entradas congeladas intactas.
- `node --test tests/*.mjs` ? 47 pass / 0 fail.
- `php artisan test --compact` ? 164 testes, 163 pass, 1 fail (baseline congelado `AgendamentoApiTest`, status null em `tests/Feature/AgendamentoApiTest.php:31`).
- Corre??es aplicadas: CSP/referrer/HSTS seguros, home local/Leaflet vendorizado, avatar/nome declarativos, foto ETag SHA-256/304 + cleanup at?mico em falha de persist?ncia + 503 GD auditado, Preflight GD JPEG/PNG/WebP.
- Riscos residuais: EXIF orienta??o parcial (3/6/8), sem transa??o distribu?da storage+banco para crash de processo, API agendamentos bloqueador externo (zona congelada), `i.ibb.co` por logo compartilhada somente leitura.
