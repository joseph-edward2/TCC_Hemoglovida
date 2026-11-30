# Design — Integração alertas do hemocentro com pedidos do doador

- Data: 2026-11-27
- Projeto: `D:\Resenhas\Hemoglovida-unificado\Hemoglovida-Unificado`

## Contexto

O painel do hemocentro publica alertas em `evento`, mas a tela `/usuario/pedidos.html` consome apenas `GET /api/v1/doador/notificacoes?tipo=pedido_doacao`, lida da tabela `notificacoes`. Hoje `NotificacaoService` existe, mas nenhum controller de produção o chama. Consequentemente, um alerta publicado não aparece para o doador.

A tela já possui filtros funcionais de cidade, raio e tipo sanguíneo; falta o produtor das notificações com o contrato esperado pelo front.

## Objetivo

Quando um hemocentro publicar um alerta, criar notificações `pedido_doacao` na tabela `notificacoes` para doadores compatíveis que tenham habilitado a preferência `alertas_hemocentros`. O alerta deve aparecer na tela de pedidos e ser filtrável por cidade/raio e pelo tipo sanguíneo exigido.

## Fora de escopo

- Campanhas (`tipo_evento = Campanha`) não serão convertidas em `pedido_doacao` nesta rodada.
- Não haverá unificação dos esquemas paralelos `evento`/`eventos` ou `notificacao`/`notificacoes`.
- Não haverá geolocalização do doador nem cálculo de distância no cadastro: o raio informado no alerta é metadado; o filtro de distância continua sendo calculado a partir da cidade selecionada pelo usuário na tela.
- Nenhuma mudança no JS nem nas chaves do JSON já consumidas pela tela de pedidos; chaves extras serão ignoradas pelo front.

## Decisões aprovadas

1. Cidade e raio serão campos explícitos no formulário do alerta, validados contra `config('hemoglovida.cidades')`.
2. Cada doador compatível recebe uma notificação com o próprio `tipo_sanguineo` em `dados`; o contrato de um único tipo por card permanece.
3. A sincronização ocorre quando o status passa a `publicado`. Edição de alerta publicado atualiza sem duplicar.
4. Pausar, excluir ou expirar remove o alerta da tela do doador.
5. Apenas doadores compatíveis e com preferência ativa recebem a notificação.
6. O alerta é classificado como `pedido_doacao` na API do doador.

## Arquitetura

Manter duas fontes, com uma ponte explícita e isolada:

- `evento` continua sendo a fonte do painel do hemocentro.
- `notificacoes` continua sendo a fonte da API e da tela do doador.
- Novo `App\Services\AlertasParaDoadoresService` converte `evento` publicado em notificações e remove/recria quando necessário.
- `NotificacaoService` continua genérico; a ponte reutiliza `criarParaDoador()` para tipo/lista branca e passa a expor `deveNotificarDoador()` para consultar a preferência sem duplicar a regra.

A ponte não substitui `HemocentroAlertaController::index()`, que continua lendo `notificacao` para KPIs e `evento` para listagem institucional.

## Mudanças de dados

### `evento`

Migration adicionando colunas nullable:

- `cidade` string
- `uf` string(2)
- `raio_km` unsignedInteger

`SalvarEventoRequest` valida:

- `cidade`: obrigatório para `alerta`, `in` nas chaves de `config('hemoglovida.cidades')`.
- `raio_km`: obrigatório para `alerta`, integer entre 1 e 500.
- `uf`: derivada da cidade configurada, não confiada ao cliente.

`dadosEvento()` passa a persistir essas colunas.

### `notificacoes.dados`

Passam a ser gravadas e preservadas as chaves:

- `evento_id`
- `expira_em` (ISO 8601)
- `cidade`
- `uf`
- `raio_km`
- `tipo_sanguineo`
- `instituicao`
- `motivo`
- `urgencia`
- `meta_doadores`
- `doadores_atuais`

`config('hemoglovida.dados_permitidos.pedido_doacao')` é ampliado com `evento_id`, `expira_em`, `raio_km` e `uf`. O front continua ignorando chaves extras.

## Fluxo

### Publicação

`HemocentroAlertaController::status()` com `status_evento = publicado`:

1. Carrega o `evento` com `Gestao\Evento`.
2. Chama `AlertasParaDoadoresService::sincronizar($evento)`.
3. O service remove notificações existentes com `dados->evento_id = id_evento`.
4. Busca doadores com `tipo_sanguineo` presente em `tipos_sanguineos` e preferência `alertas_hemocentros` ativa, usando `chunkById(500)`.
5. Para cada doador, verifica `NotificacaoService::deveNotificarDoador()` e chama `criarParaDoador()` com `tipo = pedido_doacao` e os dados mapeados.
6. Todo o ciclo roda em transação.

### Edição

`HemocentroAlertaController::update()` de evento já publicado chama o mesmo `sincronizar()`. Como o service remove e recria, não há duplicata nem card obsoleto.

### Pausa e exclusão

- `status()` com `pausado` chama `remover($eventoId)`.
- `destroy()` chama `remover($eventoId)` antes de excluir o evento.

### Expiração

`NotificacaoController` oculta registros cujo `dados->expira_em` seja menor que o momento atual. Assim o card desaparece sem depender de job novo; a limpeza física antiga permanece responsabilidade de `LimparNotificacoes`.

## Mapeamento de campos

| Evento | Notificação `pedido_doacao` |
| --- | --- |
| `titulo_evento` | `titulo` |
| `desc_evento` | `mensagem` e `motivo` |
| `local_evento` | `instituicao` |
| `cidade`, `uf`, `raio_km` | `dados.cidade`, `dados.uf`, `dados.raio_km` |
| `tipos_sanguineos` | filtro de destinatários; `dados.tipo_sanguineo` = tipo do doador |
| `urgencia` | `Crítica → critico`, `Alta → urgente`, `Média/Baixa → rotina` |
| `expiracao_evento` | `dados.expira_em` |
| total de elegíveis | `dados.meta_doadores` |
| constante | `dados.doadores_atuais = 0` |

## API e tela do doador

`ListarNotificacoesRequest`, `NotificacaoResource`, `pedidos.blade.php`, `pedidos.js` e `pedidos.css` não mudam. Em `NotificacaoController`, a única mudança é ocultar notificações com `expira_em` vencido.

A tela continua enviando:

```text
notificacoes?tipo=pedido_doacao&per_page=10&cidade=...&tipo_sanguineo=...&raio_km=...&page=N
```

Como a notificação carrega `cidade` e `tipo_sanguineo`, os filtros existentes passam a encontrar os alertas do hemocentro.

## Testes

Pest, em `tests/Feature/Gestao/Jones_HemocentroAlertasTest.php` e/ou novo teste de integração:

1. Publicar alerta cria notificações apenas para doadores compatíveis com preferência ativa.
2. Doador incompatível ou sem preferência não recebe notificação.
3. `GET /api/v1/doador/notificacoes?tipo=pedido_doacao&cidade=...&raio_km=...&tipo_sanguineo=...` retorna o alerta publicado.
4. Editar alerta publicado não duplica cards e atualiza título/urgência/cidade.
5. Pausar e excluir removem as notificações daquele `evento_id`.
6. Alerta expirado não aparece na listagem.

Node: sem novos testes, pois o contrato e o front não mudam; a suíte existente de pedidos continua cobrindo renderização, paginação e estado vazio.

## Validação

- Testes direcionados das novas regras.
- `php artisan test --compact` completo.
- `node --test tests/*.mjs` completo.
- `vendor/bin/pint --format agent` nos arquivos PHP alterados.
- `php storage/app/check-hashes.php` para confirmar que a trava não foi alterada.

## Riscos e mitigação

- Volume de doadores: `chunkById(500)` e transação por sincronização.
- JSON no SQLite: usar a sintaxe já adotada no projeto para `dados->...` e cobrir com teste SQLite.
- Campo `local` livre: não é usado como cidade; a cidade vem do select validado.
- Duplicidade: toda sincronização começa removendo notificações com o mesmo `evento_id`.