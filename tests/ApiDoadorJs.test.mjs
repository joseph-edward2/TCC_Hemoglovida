import test from 'node:test';
import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';

const caminhoApi = new URL('../public/js/usuario/api.js', import.meta.url);

if (existsSync(caminhoApi)) {
  await import(caminhoApi.href);
}

function api() {
  assert.ok(globalThis.ApiDoador, 'public/js/usuario/api.js deve existir e expor ApiDoador');

  return globalThis.ApiDoador;
}

function configurarAmbiente({ resposta } = {}) {
  const elementos = new Map();
  const chamadas = {
    fetch: [],
    redirecionamentos: [],
    recargas: [],
    erros: [],
    limpezas: [],
    elementos,
  };

  function elemento(id) {
    if (!elementos.has(id)) {
      elementos.set(id, {
        id,
        textContent: '',
        hidden: true,
        disabled: false,
        setAttribute() {},
        removeAttribute() {},
        focus() {},
      });
    }

    return elementos.get(id);
  }

  globalThis.document = {
    cookie: 'XSRF-TOKEN=abc%3D123; outro=valor',
    getElementById: elemento,
    querySelectorAll: () => [],
  };

  globalThis.window = {
    location: {
      assign(destino) {
        chamadas.redirecionamentos.push(destino);
      },
      reload() {
        chamadas.recargas.push(true);
      },
    },
  };

  globalThis.mostrarErro = (input, mensagem) => {
    chamadas.erros.push([input?.id, mensagem]);
  };

  globalThis.limparErro = (input) => {
    chamadas.limpezas.push(input?.id);
  };

  globalThis.fetch = async (url, init) => {
    chamadas.fetch.push([url, init]);

    return resposta ?? {
      ok: true,
      status: 200,
      json: async () => ({ data: { ok: true } }),
    };
  };

  return chamadas;
}

test('request envia URL, headers e corpo JSON', async () => {
  const chamadas = configurarAmbiente();

  const retorno = await api().request('login', {
    metodo: 'POST',
    dados: { identificador: '123' },
  });

  const [url, init] = chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/login');
  assert.equal(init.method, 'POST');
  assert.equal(init.credentials, 'same-origin');
  assert.equal(init.headers.Accept, 'application/json');
  assert.equal(init.headers['Content-Type'], 'application/json');
  assert.equal(init.headers['X-XSRF-TOKEN'], 'abc=123');
  assert.deepEqual(JSON.parse(init.body), { identificador: '123' });
  assert.deepEqual(retorno, { data: { ok: true } });
});

test('request mantém FormData sem Content-Type e sem corpo JSON', async () => {
  const chamadas = configurarAmbiente();
  const dados = new FormData();

  await api().request('perfil/foto', { metodo: 'POST', dados });

  const [, init] = chamadas.fetch[0];
  assert.equal(init.body, dados);
  assert.equal(init.headers['Content-Type'], undefined);
});

test('request usa GET sem corpo por padrão', async () => {
  const chamadas = configurarAmbiente();

  await api().request('/perfil');

  const [url, init] = chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/perfil');
  assert.equal(init.method, 'GET');
  assert.equal(init.body, undefined);
});

test('enviar mapeia erros 422 para campos e erro geral', async () => {
  const chamadas = configurarAmbiente({
    resposta: {
      ok: false,
      status: 422,
      json: async () => ({
        errors: {
          nome_doador: ['Informe o nome.'],
          email_doador: ['Informe o e-mail.'],
          dados: ['Não foi possível concluir.'],
        },
      }),
    },
  });

  const retorno = await api().enviar('cadastro', {
    mapaCampos: {
      nome_doador: 'nome',
      email_doador: 'email',
    },
  });

  assert.equal(retorno, null);
  assert.deepEqual(chamadas.erros, [
    ['nome', 'Informe o nome.'],
    ['email', 'Informe o e-mail.'],
  ]);
  assert.equal(chamadas.elementos.get('erro-form').textContent, 'Não foi possível concluir.');
  assert.equal(chamadas.elementos.get('erro-form').hidden, false);
});

test('enviar redireciona para login em 401', async () => {
  const chamadas = configurarAmbiente({
    resposta: {
      ok: false,
      status: 401,
      json: async () => ({ message: 'Unauthenticated.' }),
    },
  });

  const retorno = await api().enviar('perfil');

  assert.equal(retorno, null);
  assert.deepEqual(chamadas.redirecionamentos, ['login.html']);
  assert.equal(chamadas.elementos.get('erro-form').textContent, 'Faça login para continuar.');
});

test('enviar recarrega a página em 419', async () => {
  const chamadas = configurarAmbiente({
    resposta: {
      ok: false,
      status: 419,
      json: async () => ({}),
    },
  });

  const retorno = await api().enviar('perfil');

  assert.equal(retorno, null);
  assert.deepEqual(chamadas.recargas, [true]);
  assert.equal(chamadas.elementos.get('erro-form').textContent, 'Sua sessão expirou. A página será recarregada.');
});

test('enviar usa a mensagem do servidor em 429', async () => {
  const chamadas = configurarAmbiente({
    resposta: {
      ok: false,
      status: 429,
      json: async () => ({ message: 'Muitas tentativas. Tente novamente em 12 segundos.' }),
    },
  });

  const retorno = await api().enviar('login');

  assert.equal(retorno, null);
  assert.equal(chamadas.elementos.get('erro-form').textContent, 'Muitas tentativas. Tente novamente em 12 segundos.');
  assert.deepEqual(chamadas.redirecionamentos, []);
});

test('enviar desabilita o botão durante a requisição e o reabilita depois', async () => {
  configurarAmbiente();
  const botao = { disabled: false };
  const estados = [];
  const fetchPadrao = globalThis.fetch;

  globalThis.fetch = async (...argumentos) => {
    estados.push(botao.disabled);

    return fetchPadrao(...argumentos);
  };

  const retorno = await api().enviar('logout', { metodo: 'POST', botao });

  assert.deepEqual(retorno, { data: { ok: true } });
  assert.deepEqual(estados, [true]);
  assert.equal(botao.disabled, false);
});
