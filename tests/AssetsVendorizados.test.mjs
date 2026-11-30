import test from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readFileSync, statSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const caminho = (relativo) => resolve(raiz, relativo);

const viewsEditaveis = [
  'resources/views/usuario/cadastro.blade.php',
  'resources/views/usuario/login.blade.php',
  'resources/views/usuario/confirmacao.blade.php',
  'resources/views/usuario/recuperar-senha.blade.php',
  'resources/views/usuario/nova-senha.blade.php',
  'resources/views/usuario/conta.blade.php',
  'resources/views/usuario/pedidos.blade.php',
  'resources/views/usuario/dashboard.blade.php',
  'resources/views/usuario/caderneta.blade.php',
  'resources/views/usuario/termos.blade.php',
  'resources/views/usuario/privacidade.blade.php',
  'resources/views/usuario/index.blade.php',
  'resources/views/errors/404.blade.php',
  'resources/views/errors/419.blade.php',
  'resources/views/errors/429.blade.php',
  'resources/views/errors/500.blade.php',
  'resources/views/errors/503.blade.php',
];

test('views editaveis nao referenciam CDNs externas', () => {
  for (const relativo of viewsEditaveis) {
    const conteudo = readFileSync(caminho(relativo), 'utf8');

    for (const externo of ['fonts.googleapis.com', 'fonts.gstatic.com', 'cdn.jsdelivr.net', 'unpkg.com']) {
      assert.equal(conteudo.includes(externo), false, `${relativo} ainda referencia ${externo}`);
    }
  }
});

test('views do doador usam css local de Inter e Phosphor', () => {
  for (const relativo of viewsEditaveis.filter((item) => item.includes('/usuario/'))) {
    const conteudo = readFileSync(caminho(relativo), 'utf8');

    assert.match(conteudo, /@assetv\('assets\/vendor\/css\/inter\.css'\)/, `${relativo} nao carrega Inter local`);
    assert.match(conteudo, /@assetv\('assets\/vendor\/css\/phosphor\.css'\)/, `${relativo} nao carrega Phosphor local`);
  }
  const home = readFileSync(caminho('resources/views/usuario/index.blade.php'), 'utf8');
  assert.match(home, /@assetv\('assets\/vendor\/leaflet\/leaflet\.css'\)/);
  assert.match(home, /@assetv\('assets\/vendor\/leaflet\/leaflet\.js'\)/);
});

test('assets vendorizados existem e nao estao vazios', () => {
  const arquivos = [
    'public/assets/vendor/css/inter.css',
    'public/assets/vendor/css/phosphor.css',
    'public/assets/vendor/fonts/inter/Inter-Regular.woff2',
    'public/assets/vendor/fonts/phosphor/Phosphor-Regular.woff2',
    'public/assets/vendor/fonts/phosphor/Phosphor-Fill.woff2',
    'public/assets/vendor/fonts/phosphor/Phosphor-Bold.woff2',
    'public/assets/vendor/leaflet/leaflet.css',
    'public/assets/vendor/leaflet/leaflet.js',
    'public/assets/vendor/leaflet/images/marker-icon.png',
  ];

  for (const relativo of arquivos) {
    const absoluto = caminho(relativo);

    assert.equal(existsSync(absoluto), true, `${relativo} nao existe`);
    assert.ok(statSync(absoluto).size > 0, `${relativo} esta vazio`);
  }
});

test('css vendorizado referencia apenas arquivos locais existentes', () => {
  for (const relativo of ['public/assets/vendor/css/inter.css', 'public/assets/vendor/css/phosphor.css']) {
    const absoluto = caminho(relativo);
    const conteudo = readFileSync(absoluto, 'utf8');
    const referencias = [...conteudo.matchAll(/url\(["']?([^"')]+)["']?\)/g)].map((correspondencia) => correspondencia[1]);

    assert.ok(referencias.length > 0, `${relativo} nao declara fontes`);

    for (const referencia of referencias) {
      assert.equal(/^https?:/.test(referencia), false, `${relativo} referencia ${referencia}`);
      const alvo = resolve(dirname(absoluto), referencia.split('#')[0]);
      assert.equal(existsSync(alvo), true, `${relativo} referencia arquivo ausente: ${referencia}`);
    }
  }
});

test('js das telas antigas nao chama APIs falsas', () => {
  const arquivos = [
    'public/js/hemocentro/alertas.js',
    'public/js/hospital/estoque.js',
    'public/js/hospital/pedidos.js',
    'public/js/gestao/hospital/estoque.js',
  ];

  for (const relativo of arquivos) {
    const conteudo = readFileSync(caminho(relativo), 'utf8');

    for (const dominio of ['api.placeholder.com', 'api.example.com', 'api.exemplo.com']) {
      assert.equal(conteudo.includes(dominio), false, `${relativo} ainda referencia ${dominio}`);
    }
  }
});
