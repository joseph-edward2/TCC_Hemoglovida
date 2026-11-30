import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const ler = (relativo) => readFileSync(resolve(raiz, relativo), 'utf8');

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
