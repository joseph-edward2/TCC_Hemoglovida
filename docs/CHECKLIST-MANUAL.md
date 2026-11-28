# Checklist manual — módulo do doador

## Preparação

1. Confirmar que o site Herd do projeto está disponível (não iniciar servidor manualmente).
2. Aplicar migrações e seed de demonstração, copiando a senha exibida no output (ela muda a cada execução):
   ```bash
   php artisan migrate
   php artisan db:seed --class=DoadorDemoSeeder
   php storage/app/check-hashes.php
   ```
3. Verificar no DevTools que não há `localStorage`/`sessionStorage` contendo CPF, token QR ou senha.

## Cadastro, login e recuperação

- [ ] `cadastro.html`: enviar formulário válido; conferir POST `/api/v1/doador/cadastro` com `data_nasc_doador` em ISO e `aceite_termos: true`; botão desabilitado durante a requisição e redirect para `login.html?cadastro=ok`, que exibe a mensagem de sucesso e limpa a query.
- [ ] Enviar formulário inválido; erros aparecem nos campos via `mostrarErro`, sem `alert()`.
- [ ] `login.html`: entrar com `doador.demo@hemoglovida.test` ou CPF/telefone e a senha gerada pelo seeder; conferir POST `/login` e redirect para `confirmacao.html`.
- [ ] `confirmacao.html`: preencher 6 dígitos; ver POST `/login/codigo` e redirect para `dashboard.html`. Testar "Reenviar código" e o contador de 60s.
- [ ] `recuperar-senha.html`: enviar e-mail; ver mensagem genérica, seção de reenvio e contador. Nenhuma diferença de resposta entre e-mail existente e inexistente.
- [ ] `nova-senha.html?email=...&token=...`: redefinir senha; ver POST `/senha/redefinir` com `email`, `token` e confirmação; redirect para `login.html`.

## Home e ?rea autenticada

- [ ] `index.html` (home): carrega sem erros de console; mapa Leaflet renderiza com tiles OSM; sem requisi??es a `unpkg.com`, `cdn.jsdelivr.net`, `fonts.googleapis.com` ou `fonts.gstatic.com`; CSS/JS locais versionados com `?v=`.
- [ ] `dashboard.html`: sauda??o "Bem vindo, {primeiro nome}", avatar real quando houver foto (fallback ?cone quando n?o houver), total de doa??es/vidas/hemocentros, protocolo e hemocentro do pr?ximo agendamento, campanhas, visitados, alertas e n?o lidas v?m da API. Bot?es Cancelar/Reagendar aparecem apenas com agendamento; n?o aparecem "2.5km", "45%" ou nomes fixos de demonstra??o.
- [ ] Navbar do doador: exibe nome/avatar ap?s carregamento; em p?ginas sem navbar pr?-preenchida, perfil ? buscado e aplicado sem erro.
- [ ] `pedidos.html`: cards e estat?sticas v?m de `/notificacoes?tipo=pedido_doacao&per_page=10`; `meta_resumo` alimenta "Total" e "Cr?ticos"; pagina??o incremental para `page=N`, estado vazio sem cards e bot?o "Quero ajudar" levando a `agendamentos.html`.
- [ ] `caderneta.html`: dados v?m de `/caderneta/resumo` e `/caderneta?apenas_doacoes=true`; QR gerado localmente a partir de `/qr`, sem requisi??o a `api.qrserver.com`; token renovado automaticamente antes de 5 minutos.
- [ ] `conta.html`: perfil carregado via `/perfil`; alterar e-mail e telefone com `senha_atual`; alterar senha no modal; salvar prefer?ncias; enviar/remover foto via `/perfil/foto`; encerrar sess?o via `/logout`; encerrar conta com confirma??o e `senha_atual`. Nenhuma senha real aparece no campo desabilitado.
- [ ] `conta.html`: com foto cadastrada, bot?o "Remover foto" fica vis?vel; ap?s remov?-la, bot?o desaparece e avatar volta ao placeholder/fallback.
- [ ] `termos.html` e `privacidade.html`: abrir pelos links do cadastro, conferir t?tulos e CSS local; nenhuma requisi??o a `fonts.googleapis.com`, `fonts.gstatic.com` ou `cdn.jsdelivr.net`.

## Erros e segurança

- [ ] Forçar `422` (campo inválido) e conferir mensagem no campo correspondente e no `#erro-form`.
- [ ] Forçar `401` (sessão expirada) e conferir redirect para `login.html`.
- [ ] Forçar `419` (CSRF expirado) e conferir recarga com mensagem amigável.
- [ ] Forçar `429` e conferir mensagem do servidor com `Retry-After`.
- [ ] Conferir no DevTools que requisições usam `credentials: same-origin` e header `X-XSRF-TOKEN`.
- [ ] Confirmar que nenhuma resposta de notificação expõe campos fora da lista branca.

## Verificações automatizadas de apoio

```bash
node --test tests/*.mjs
php artisan test --compact
php storage/app/check-hashes.php
php artisan hemoglovida:preflight
vendor/bin/pint --format agent
```

A suíte completa deve apresentar apenas a falha pré-existente de `AgendamentoApiTest`. A trava de hashes deve terminar com `OK: 28 entradas congeladas intactas.`
