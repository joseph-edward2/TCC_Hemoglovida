# Segurança do módulo do doador

- Sessão criptografada (`SESSION_ENCRYPT=true`), cookies `SameSite=Lax`, CSRF ativo e header `X-Content-Type-Options: nosniff` em todas as respostas.
- Respostas JSON e páginas autenticadas usam `Cache-Control: no-store`; JSON também recebe `Content-Security-Policy: default-src 'none'`.
- Senhas validadas com no mínimo 8 caracteres, maiúsculas, minúsculas, números e símbolos; opcionalmente `uncompromised()` via `HEMOGLOVIDA_SENHA_VAZADA=true`.
- Alterações de e-mail, telefone, senha e encerramento de conta exigem `senha_atual`.
- Troca de senha atualiza `senha_alterada_em`, rehash da credencial, `logoutOtherDevices()` e o carimbo da sessão; sessões com carimbo antigo recebem `401`/redirect.
- Desafio de login armazena apenas `hash` do código em sessão, com validade de 600s, 5 tentativas, reenvio mínimo de 60s e máximo de 3.
- Rate limiters: `doador-login`, `doador-codigo`, `doador-cadastro`, `doador-senha`, `doador-foto`, `doador-api`. O helper de front traduz `429` usando a mensagem do servidor e `Retry-After`.
- Consultas de notificações, caderneta e dashboard filtram pelo doador autenticado; recursos alheios retornam `404`.
- `GET /notificacoes` aplica lista branca em `dados` conforme o tipo da notificação; campos não autorizados nunca são serializados.
- Fotos: JPG/PNG/WebP, até 2 MB e 4096px, armazenadas no disco privado `local`, servidas pelo endpoint autorizado com tipo MIME detectado no servidor.
- QR: token aleatório de 40 caracteres com TTL de 300s, guardado em cache pela chave `sha256(token)` e apontando apenas para o `id` do doador. Gerar um novo token invalida o anterior. Não existe mais `/qr/validar` nem payload com CPF/expiração assinada exposto ao cliente.
- A imagem do QR é gerada no navegador pelo vendor local `qrcode-generator@1.4.4`; nenhum serviço externo de QR é carregado e o token nunca é gravado em `localStorage`/`sessionStorage`.
- O helper `ApiDoador` envia `X-XSRF-TOKEN` lido do cookie `XSRF-TOKEN`, usa `credentials: 'same-origin'`, desabilita botões durante a requisição e limpa/mapeia erros de validação para os campos correspondentes.
- Erros `401`, `419` e `429` são tratados sem expor detalhes internos: redirect para login, recarga com mensagem genérica e mensagem do servidor, respectivamente.
- Fotos de perfil são regravadas no servidor antes de ir para o disco privado, removendo EXIF/metadados da imagem; o endpoint de leitura usa `Cache-Control: no-store`.
- Exportação de dados não inclui hash de senha nem caminho da foto; arquivos sensíveis não são logados.
- Cabeçalhos adicionais nas páginas do doador e na home: `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `Cross-Origin-Opener-Policy: same-origin`, `Cross-Origin-Resource-Policy: same-origin`, `Permissions-Policy` e CSP com `frame-ancestors 'none'`.
- A CSP é hardcoded em `config/hemoglovida.php` e não pode ser enfraquecida por variável de ambiente; a home usa uma CSP separada e documentada para `unpkg.com`, `cdn.jsdelivr.net`, `fonts.googleapis.com` e `fonts.gstatic.com`, enquanto as páginas autenticadas permanecem restritas a `self`, `data:` e `i.ibb.co`.
- Respostas JSON da API usam `Content-Security-Policy: default-src 'none'` e `Cache-Control: no-store`.
- HSTS é opcional fora de produção e obrigatório em produção (`HEMOGLOVIDA_HSTS_ENABLED=true`), somente após confirmar HTTPS válido em toda a cadeia; o preflight falha se estiver desligado em produção.
- O canal `seguranca` usa Monolog com rotação diária e um processador que redaciona senha, código, token, CPF, e-mail, telefone e identificadores.
- A trilha registra login (inclusive falhas com identificador em hash), verificação/reenvio de código, logout, recuperação/redefinição de senha, alterações de perfil, upload/remoção de foto, geração de QR e exclusão de conta, sem gravar valores sensíveis.
- `php artisan hemoglovida:preflight` verifica configuração, banco, diretórios e assets locais, e sinaliza a API de agendamentos sem autenticação como `BLOQUEADOR EXTERNO`.

## Zona congelada

Agendamentos, hemocentros e eventos permanecem intocáveis. A API `/api/v1/agendamentos` continua sem autenticação de doador e é consumida apenas pela página congelada `agendamentos.html`; nenhum fluxo novo do doador a utiliza. A trava `php storage/app/check-hashes.php` verifica as 28 entradas protegidas.
