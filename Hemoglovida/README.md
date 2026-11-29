# Hemoglovida

Aplicação Laravel para doadores: cadastro, login em duas etapas por e-mail, painel, pedidos de doação, caderneta com QR local, perfil, foto e exportação de dados.

## Ambiente de desenvolvimento

O projeto é servido pelo Laravel Herd. Não iniciar servidor manualmente.

```bash
php artisan migrate
php artisan db:seed --class=DoadorDemoSeeder
php storage/app/check-hashes.php
```

O seeder imprime uma senha nova a cada execução e recusa `APP_ENV=production`.

## Testes

```bash
php artisan test --compact
node --test tests/*.mjs
php storage/app/check-hashes.php
vendor/bin/pint --format agent
```

A suíte PHP mantém uma falha pré-existente e congelada em `AgendamentoApiTest`; os demais testes devem passar.

## Documentação

- `docs/AUDITORIA-DOADOR.md` — auditoria final A1–A9.
- `docs/PRONTO-PARA-DEPLOY.md` — resultado das verificações e pendências externas.
- `docs/DEPLOY.md` — configuração e publicação.
- `docs/CHECKLIST-MANUAL.md` — validação em navegador.
- `docs/API-DOADOR.md` — contrato da API do doador.
- `docs/SEGURANCA-DOADOR.md` — decisões de segurança.
- `docs/DECISOES.md` — decisões de implementação.
- `docs/RISCOS-CONHECIDOS.md` — riscos e limites da zona congelada.

## Zona congelada

Agendamentos, hemocentros e eventos não podem ser alterados. A trava `php storage/app/check-hashes.php` verifica 25 arquivos e 3 linhas de rota e deve terminar com `OK: 28 entradas congeladas intactas.`

`APP_LOCALE`, timezone `UTC` e `lang/` foram preservados para não alterar a API e as páginas congeladas de agendamentos.
