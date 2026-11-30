# Deploy — Hemoglovida

## Pré-requisitos

- PHP 8.4 com extensões usadas pelo Laravel e pelo banco configurado.
- Composer disponível no servidor; nenhuma dependência PHP nova foi adicionada nesta tarefa.
- Banco configurado. Neste ambiente apenas SQLite foi validado; em MySQL, executar as verificações abaixo antes de publicar.
- Opcional, mas recomendado em múltiplas instâncias: store compartilhado (Redis) para sessão, cache dos rate limiters e token QR.
- HTTPS obrigatório em produção.

## Configuração

1. Copiar `.env.production.example` para `.env` e preencher credenciais reais.
2. Gerar a chave:
   ```bash
   php artisan key:generate
   ```
3. Ajustar no `.env`:
   - `APP_URL` com HTTPS e domínio final.
   - `APP_FORCE_HTTPS=true`.
   - `APP_TRUSTED_HOSTS` com o host público.
   - `APP_TRUSTED_PROXIES` conforme o proxy/carga balanceadora.
   - `SESSION_SECURE_COOKIE=true`.
   - `HEMOGLOVIDA_HSTS_ENABLED=true` somente após confirmar HTTPS em toda a cadeia.
   - `MAIL_*` para o provedor de e-mail.
   - `HEMOGLOVIDA_NOTIFICACOES_RETENCAO_DIAS` e `HEMOGLOVIDA_LOGS_AUDITORIA_DIAS` conforme a política de retenção.
   - `HEMOGLOVIDA_AUDITORIA_CANAL=seguranca`.
4. A CSP é fixa em `config/hemoglovida.php`; não existe variável de ambiente para enfraquecê-la. A home pública tem CSP própria para os CDNs que ainda carrega; as páginas autenticadas do doador usam a CSP restritiva.
5. Nunca executar `DoadorDemoSeeder` em produção: o seeder recusa `APP_ENV=production`.

## Publicação

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan hemoglovida:preflight
```

Permissões de escrita: `storage/`, `storage/framework/`, `storage/logs/` e `bootstrap/cache/`.

O preflight deve terminar com `Preflight concluído sem falhas.` Em `APP_ENV=production`, ele também exige `HEMOGLOVIDA_HSTS_ENABLED=true` e `APP_URL` HTTPS. A linha `BLOQUEADOR EXTERNO` sobre `/api/v1/agendamentos` é conhecida e herdada da zona congelada; ela impede a liberação irrestrita da API, mas não é causada pelo módulo do doador.

## Agendador

Configurar uma entrada no cron do servidor:

```cron
* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

As tarefas diárias registradas limpam tokens de redefinição e notificações antigas.

## Verificação pós-deploy

- [ ] `php artisan hemoglovida:preflight` (inclui verifica??o de GD para upload de foto)
- [ ] `php storage/app/check-hashes.php` → `OK: 28 entradas congeladas intactas.`
- [ ] Login em duas etapas recebe o código por e-mail.
- [ ] Link de redefinição começa com `https://`.
- [ ] `storage/logs/seguranca.log` registra eventos sem senha, código, token, CPF ou e-mail em claro.
- [ ] Páginas do doador respondem com CSP, `noindex` e `Cache-Control: no-store` quando apropriado.
- [ ] Executar o checklist manual em `docs/CHECKLIST-MANUAL.md`.
