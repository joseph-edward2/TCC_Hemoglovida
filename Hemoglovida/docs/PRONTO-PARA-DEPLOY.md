# Pronto para deploy

Data da verificação: 2026-11-25.

## Resultado automatizado

| Verificação | Resultado |
|---|---|
| `php storage/app/check-hashes.php` | `OK: 28 entradas congeladas intactas.` |
| `php artisan test --compact` | 158 testes; 157 aprovados; 919 assertions; 1 falha pré-existente de `AgendamentoApiTest`. |
| `node --test tests/*.mjs` | 47 aprovados; 0 falhas. |
| `php artisan hemoglovida:preflight` | `Preflight concluído sem falhas.` + `BLOQUEADOR EXTERNO` conhecido na API de agendamentos. |
| `vendor/bin/pint --format agent <arquivos alterados>` | Aplicado; nenhum arquivo congelado incluído. |

A falha de `AgendamentoApiTest` é idêntica ao baseline: `AgendamentoController::store()` não grava `status`, o banco aplica o default `agendado` e o resource serializa o modelo em memória sem `fresh()`. Corrigi-la exigiria alterar a zona congelada; não foi feito.

## Itens concluídos

- Segurança HTTP: cabeçalhos completos, HSTS opcional, CSP fixa para HTML (com CSP separada na home), CSP para JSON, hosts/proxies confiáveis, páginas de erro e `robots.txt`.
- Auditoria: eventos de login, código, logout, recuperação/redefinição de senha, perfil, foto, QR e exclusão de conta, com dados sensíveis redacionados.
- Assets: Inter e Phosphor vendorizados para as páginas do doador; páginas de erro sem CDN externa. A home pública ainda usa os CDNs documentados em `RISCOS-CONHECIDOS.md` e está coberta por CSP própria.
- Front: "Remover foto" visível conforme a presença de foto; jornada completa e varreduras estáticas cobertas por testes.
- Documentação: auditoria, decisões, riscos, segurança, API, deploy, checklist manual e README atualizados.

## Pendências que dependem de você

1. **Bloqueador externo**: `/api/v1/agendamentos` permanece sem autenticação. É preciso autorizar alteração fora da zona congelada antes de considerar essa API segura.
2. **MySQL**: n?o h? inst?ncia MySQL verificada neste ambiente. Repetir migra??es, testes e preflight no banco de produ??o antes de publicar; se n?o for poss?vel, registrar `N?O VERIFICADO EM MYSQL`.
3. **Navegador**: não há navegador neste ambiente. Executar `docs/CHECKLIST-MANUAL.md` em staging, validando sessão real, CSRF, e-mail, upload de foto e visualização do QR.
4. **Versionamento**: o diretório não é um repositório Git ativo aqui. `database/database.sqlite` agora é ignorado por `.gitignore`; se o arquivo já estiver versionado no repositório real, usar `git rm --cached database/database.sqlite` em commit separado, sem apagar o arquivo local.
5. **Idioma**: `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, timezone `UTC` e `lang/` foram preservados. `.env.production.example` continua com `APP_LOCALE=en` conforme a configuração existente; confirmar se é o desejado para o domínio de agendamentos.
6. **Views com CDN**: a home pública `usuario/index.blade.php` ainda referencia Google Fonts/jsDelivr/unpkg e agora tem CSP própria; as views congeladas `usuario/agendamentos.blade.php` e `usuario/local.blade.php` mantêm referências externas e não foram alteradas.

## Não verificado neste ambiente

- Funcionamento visual em navegador real.
- Entrega SMTP real e recebimento de e-mail.
- MySQL/PostgreSQL em produção.
- Comportamento atrás de proxy HTTPS real (HSTS e `X-Forwarded-*`).

Consulte `docs/DEPLOY.md` para a sequência de publicação.
