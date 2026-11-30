# API do Doador — Hemoglovida

Base: `/api/v1/doador`

Todas as rotas usam sessão Laravel (`web`), CSRF e o guard `doador`. As páginas HTML consomem a API pelo helper `public/js/usuario/api.js`, que envia `X-XSRF-TOKEN` a partir do cookie `XSRF-TOKEN`, usa `credentials: 'same-origin'` e interpreta respostas `application/json`.

## Convenções

- Recursos são envelopados em `data`. Listas paginadas também incluem `links` e `meta`.
- Erros de validação retornam `422` com `message` e `errors` (por campo).
- `401` encerra a sessão local e redireciona para `login.html`; `419` recarrega a página; `429` usa a mensagem do corpo e o cabeçalho `Retry-After`.
- Respostas JSON e páginas autenticadas usam `Cache-Control: no-store`; JSON também recebe `Content-Security-Policy: default-src 'none'`.
- Eventos sensíveis de autenticação, perfil, foto, QR e conta são registrados no canal `seguranca`, sem senha, código, token, CPF ou e-mail em claro.
- Identificadores de agendamento em `/caderneta/{agendamento}` pertencem ao doador autenticado; registros de outros doadores retornam `404`.

## Públicas

| Método | Rota | Descrição |
|---|---|---|
| POST | `/cadastro` | Cadastra doador e envia código de verificação por e-mail. |
| POST | `/login` | Inicia login com CPF/telefone + senha. |
| POST | `/login/codigo` | Valida o código de 6 dígitos. |
| POST | `/login/codigo/reenviar` | Reenvia o código (intervalo mínimo de 60s, máximo de 3). |
| POST | `/senha/esqueci` | Envia link de redefinição; resposta genérica. |
| POST | `/senha/redefinir` | Redefine a senha a partir de `email` + `token`. |

## Autenticadas

| Método | Rota | Descrição |
|---|---|---|
| POST | `/logout` | Encerra a sessão do doador. |
| GET | `/perfil` | Dados do perfil, preferências e resumo da senha. |
| PUT | `/perfil` | Atualiza preferências de notificação. |
| PUT | `/perfil/email` | Altera e-mail (exige `senha_atual`). |
| PUT | `/perfil/telefone` | Altera telefone (exige `senha_atual`). |
| PUT | `/perfil/senha` | Altera senha, rehash e invalida outras sessões. |
| POST | `/perfil/foto` | Envia foto (JPG/PNG/WebP, até 2 MB). |
| GET | `/perfil/foto` | Serve a foto do próprio doador. |
| DELETE | `/perfil/foto` | Remove a foto. |
| GET | `/perfil/exportar` | Exporta dados pessoais (LGPD), sem hash de senha. |
| DELETE | `/conta` | Encerra conta (exige `senha_atual`). |
| GET | `/notificacoes` | Lista paginada do próprio doador. |
| GET | `/notificacoes/nao-lidas/count` | Contador de não lidas. |
| GET | `/notificacoes/{notificacao}` | Detalhe da notificação. |
| POST | `/notificacoes/{notificacao}/ler` | Marca como lida. |
| POST | `/notificacoes/ler-todas` | Marca todas como lidas. |
| DELETE | `/notificacoes/{notificacao}` | Remove notificação. |
| GET | `/dashboard` | Resumo de doações, campanhas, alertas e agendamento. |
| GET | `/caderneta/resumo` | Nome, tipo sanguíneo, total de doações e dias desde a última. |
| GET | `/caderneta` | Histórico paginado de agendamentos/coletas. |
| GET | `/caderneta/{agendamento}` | Detalhe do agendamento do próprio CPF. |
| GET | `/caderneta/{agendamento}/comprovante` | Comprovante em PDF (`application/pdf`). |
| GET | `/qr` | Gera token opaco de acesso com TTL de 300s. |

## Contratos usados pelo front

### `GET /notificacoes`

Filtros aceitos: `tipo`, `urgencia`, `tipo_sanguineo`, `lida`, `per_page` (máx. 20), `page`. Cada item expõe `id`, `tipo`, `titulo`, `mensagem`, `dados`, `lida`, `lida_em` e `criado_em`. O campo `dados` passa por lista branca conforme `config/hemoglovida.php`; nunca recebe CPF ou campos arbitrários.

A resposta inclui `meta_resumo` com `total` e `criticos`, calculados sobre os filtros aplicados antes da paginação.

### `GET /dashboard`

Retorna `data.doador`, `data.doacoes`, `data.proximo_agendamento`, `data.hemocentros_visitados`, `data.campanhas_proximas`, `data.alertas_criticos` e `data.notificacoes_nao_lidas`. Campos sem origem na API (distância, meta atingida) foram removidos do front.

### `GET /caderneta/resumo`

Retorna `nome_doador`, `tipo_sanguineo`, `sexo_doador` (por extenso), `data_nasc_doador`, `total_doacoes` e `dias_desde_ultima`. O histórico usa `/caderneta?apenas_doacoes=true`.

### `GET /qr`

Retorna `data.token`, `data.expira_em` e `data.validade_segundos`. O token é aleatório, armazenado em cache por hash SHA-256 e vinculado ao `id` do doador; não contém CPF nem dados pessoais. O front gera a imagem localmente com `qrcode-generator@1.4.4` e renova o token 30s antes da expiração.

## Configuração

- `HEMOGLOVIDA_PROTEGER_PAGINAS=false`: quando `true`, as páginas `dashboard.html`, `caderneta.html`, `conta.html` e `pedidos.html` exigem sessão ativa.
- `HEMOGLOVIDA_SENHA_VAZADA=false`: quando `true`, adiciona `uncompromised()` à validação de senha.
- `SESSION_ENCRYPT=true`: exigido para as sessões do doador.
- `MAIL_MAILER=log`: recomendado em desenvolvimento para inspecionar e-mails de código e redefinição.

## Seed de demonstração

```bash
php artisan db:seed --class=DoadorDemoSeeder
```

Cria ou reutiliza `doador.demo@hemoglovida.test` e gera uma senha aleatória de 16 caracteres a cada execução, exibida no output e salva como hash. As notificações de exemplo são idempotentes; a senha é rotacionada mesmo para um doador existente. O seeder lança exceção em produção.
