import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { runInNewContext } from 'node:vm';

const raiz = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const ler = (relativo) => readFileSync(resolve(raiz, relativo), 'utf8');

test('o botão de chegada só abre a conferência na quarta etapa e o documento continua acessível', async () => {
  class Elemento extends EventTarget {
    children = [];
    classList = { add() {} };
    appendChild(filho) { this.children.push(filho); }
    focus() {}
  }

  const listaPedidos = new Elemento();
  listaPedidos.dataset = { url: '/pedidos', bolsasUrl: '/bolsas/__ID__' };
  const elementos = {
    listaPedidos,
    acaoConfirmarChegada: { content: { firstElementChild: { cloneNode: () => new Elemento() } } },
    overlayChegada: new Elemento(),
    listaBolsasChegada: new Elemento(),
    btnFecharChegada: new Elemento(),
    btnConfirmarRecebimento: new Elemento(),
    conferiBolsas: new Elemento(),
  };
  const status = ['recusado', 'pendente', 'em_analise', 'em_separacao', 'enviado', 'entregue'];
  const pedidos = status.map((status_ped, etapa) => ({ id_ped: 10 + etapa, status_ped, etapa, url_requisicao: '/pdf/' + etapa }));
  const consultas = [];

  runInNewContext(ler('public/js/gestao/hospital/pedidos_jose.js'), {
    document: { getElementById: (id) => elementos[id], createElement: () => new Elemento(), addEventListener() {} },
    window: { location: { search: '' } },
    URLSearchParams,
    buscarDaAPI: async (url) => {
      consultas.push(url);
      if (url.startsWith('/pedidos?')) return { data: pedidos };
      if (url === '/bolsas/14') return [{ isbt_formatado: 'LOTE-A', quantidade_reservada: 2 }];
      return {};
    },
  });
  await new Promise((resolve) => setImmediate(resolve));

  const botoes = listaPedidos.children.map((linha) => linha.children[3].children.at(-1));
  assert.deepEqual(botoes.map((botao) => botao.disabled), [true, true, true, true, false, true]);
  assert.equal(listaPedidos.children[4].children[4].children[0].href, '/pdf/4');
  botoes[4].dispatchEvent(new Event('click'));
  await new Promise((resolve) => setImmediate(resolve));
  assert.equal(consultas.at(-1), '/bolsas/14');
  assert.equal(elementos.overlayChegada.hidden, false);
  assert.equal(elementos.listaBolsasChegada.children[0].children[0].textContent, 'Lote LOTE-A · 2 unid.');
  assert.equal(elementos.btnConfirmarRecebimento.disabled, true);
  elementos.conferiBolsas.checked = true;
  elementos.conferiBolsas.dispatchEvent(new Event('change'));
  assert.equal(elementos.btnConfirmarRecebimento.disabled, false);
});

test('login do hemocentro usa o mesmo css e a mesma estrutura do login do hospital', () => {
  const hemocentro = ler('resources/views/gestao/hemocentro/Hem_Login.blade.php');
  const hospital = ler('resources/views/gestao/hospital/Hospital_Login.blade.php');
  const cssCompartilhado = [
    'css/gestao/hospital/base_jose.css',
    'css/gestao/hospital/login_jose.css',
  ];
  const blocos = [
    'hero__badge',
    'hero__logo',
    'hero__name',
    'hero__subtitle',
    'class="card"',
  ];

  for (const css of cssCompartilhado) {
    assert.ok(hemocentro.includes(css), `login do hemocentro nao carrega ${css}`);
    assert.ok(hospital.includes(css), `login do hospital nao carrega ${css}`);
  }

  for (const bloco of blocos) {
    assert.ok(hemocentro.includes(bloco), `login do hemocentro nao tem ${bloco}`);
    assert.ok(hospital.includes(bloco), `login do hospital nao tem ${bloco}`);
  }
});

test('alertas do hemocentro nao sobrescrevem o cabecalho compartilhado', () => {
  const css = ler('public/css/gestao/hemocentro/alertas.css');
  const redefinicoes = [
    '.header {',
    '.header-left {',
    '.header-nav',
    '.main {',
    '.page-header {',
    '.page-title {',
  ];

  for (const seletor of redefinicoes) {
    assert.equal(css.includes(seletor), false, `alertas.css ainda redefine ${seletor}`);
  }

  const view = ler('resources/views/gestao/hemocentro/Hem_Alertas.blade.php');
  assert.match(view, /gestao\/hemocentro\/style\.css/);
  assert.match(view, /gestao\/hemocentro\/alertas\.css/);
});

test('conta do hemocentro usa o mesmo css da conta do hospital', () => {
  const hemocentro = ler('resources/views/gestao/hemocentro/Hem_Usuario.blade.php');
  const hospital = ler('resources/views/gestao/hospital/Hospital_usuario.blade.php');
  const cssCompartilhado = [
    'css/gestao/hospital/base_jose.css',
    'css/gestao/hospital/usuario_jose.css',
  ];

  for (const css of cssCompartilhado) {
    assert.ok(hemocentro.includes(css), `conta do hemocentro nao carrega ${css}`);
    assert.ok(hospital.includes(css), `conta do hospital nao carrega ${css}`);
  }
});
