import test from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readFileSync, readdirSync } from 'node:fs';
import vm from 'node:vm';

await import(new URL('../public/js/usuario/api.js', import.meta.url).href);
for (const nome of ['validators', 'masks']) {
  const arquivo = new URL(`../public/js/usuario/${nome}.js`, import.meta.url);
  vm.runInThisContext(readFileSync(arquivo, 'utf8'), { filename: arquivo.pathname });
}

class Elemento {
  constructor(id = '') {
    this.id = id;
    this.value = '';
    this.checked = false;
    this.disabled = false;
    this.hidden = true;
    this.dataset = {};
    this.style = {};
    this.attributes = {};
    this.listeners = {};
    this.children = [];
    this._textContent = '';
    this.classes = new Set();
    this.src = '';
    this.classList = {
      add: (...classes) => classes.forEach((classe) => this.classes.add(classe)),
      remove: (...classes) => classes.forEach((classe) => this.classes.delete(classe)),
      contains: (classe) => this.classes.has(classe),
      toggle: (classe, forcar) => {
        const ativo = forcar ?? !this.classes.has(classe);
        if (ativo) {
          this.classes.add(classe);
        } else {
          this.classes.delete(classe);
        }

        return ativo;
      },
    };
  }

  get textContent() {
    return this._textContent + this.children.map((filho) => filho.textContent).join('');
  }

  set textContent(valor) {
    this._textContent = String(valor);
    this.children = [];
  }

  addEventListener(tipo, callback) {
    (this.listeners[tipo] ||= []).push(callback);
  }

  dispatch(tipo, evento = {}) {
    (this.listeners[tipo] || []).forEach((callback) => callback({
      preventDefault() {},
      stopPropagation() {},
      currentTarget: this,
      target: this,
      ...evento,
    }));
  }

  click() {
    this.dispatch('click');
  }

  appendChild(filho) {
    this.children.push(filho);
    filho.parentNode = this;

    return filho;
  }

  replaceChildren(...filhos) {
    this.children = filhos;
    filhos.forEach((filho) => {
      filho.parentNode = this;
    });
  }

  querySelector() {
    return null;
  }

  querySelectorAll() {
    return [];
  }

  closest() {
    return this;
  }

  setAttribute(chave, valor) {
    this.attributes[chave] = String(valor);
  }

  getAttribute(chave) {
    return this.attributes[chave] ?? null;
  }

  removeAttribute(chave) {
    delete this.attributes[chave];
  }

  focus() {}
}

function respostaJson(dados, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    json: async () => dados,
  };
}

function ambiente({ elementos = {}, seletores = {}, respostas = [], search = '' } = {}) {
  const mapa = new Map();
  const chamadas = {
    fetch: [],
    alertas: [],
    redirecionamentos: [],
    recargas: [],
    observados: [],
    observadores: [],
    respostas,
  };

  function obter(id) {
    if (!mapa.has(id)) {
      mapa.set(id, new Elemento(id));
    }

    return mapa.get(id);
  }

  Object.entries(elementos).forEach(([id, propriedades]) => {
    Object.assign(obter(id), propriedades);
  });

  const mapaSeletores = {};
  function registrarSeletor(seletor, ids) {
    mapaSeletores[seletor] = ids.map(obter);
  }

  Object.entries(seletores).forEach(([seletor, ids]) => registrarSeletor(seletor, ids));

  globalThis.document = {
    cookie: 'XSRF-TOKEN=abc%3D123',
    hidden: false,
    listeners: {},
    addEventListener(tipo, callback) {
      (this.listeners[tipo] ||= []).push(callback);
    },
    getElementById: obter,
    querySelector(seletor) {
      return mapaSeletores[seletor]?.[0] ?? null;
    },
    querySelectorAll(seletor) {
      return mapaSeletores[seletor] ?? [];
    },
    createElement() {
      return new Elemento();
    },
    body: new Elemento('body'),
  };

  globalThis.window = {
    location: {
      href: '',
      search,
      assign(destino) {
        this.href = destino;
        chamadas.redirecionamentos.push(destino);
      },
      reload() {
        chamadas.recargas.push(true);
      },
    },
    history: {
      replaceState(estado, titulo, destino) {
        chamadas.redirecionamentos.push(destino);
      },
    },
  };

  globalThis.fetch = async (url, init) => {
    chamadas.fetch.push([url, init]);

    return respostas.shift() ?? respostaJson({ data: {} });
  };

  globalThis.alert = (mensagem) => {
    chamadas.alertas.push(mensagem);
  };

  globalThis.prompt = () => 'Senha@123';
  globalThis.IntersectionObserver = class {
    constructor(callback, opcoes) {
      this.callback = callback;
      this.opcoes = opcoes;
      chamadas.observadores.push(this);
    }

    observe(elemento) {
      chamadas.observados.push(elemento);
    }

    unobserve() {}
  };

  globalThis.MutationObserver = class {
    constructor(callback) {
      this.callback = callback;
      this.desconectado = false;
      chamadas.mutacoes = chamadas.mutacoes || [];
      chamadas.mutacoes.push(this);
    }
    observe() {}
    disconnect() { this.desconectado = true; }
    disparar() { this.callback([]); }
  };

  return { chamadas, documento: globalThis.document, elemento: obter, registrarSeletor };
}

async function carregarLayout() {
  const sufixo = `${Date.now()}-${Math.random()}`;
  await import(new URL(`../public/js/usuario/layout-doador.js?teste=${sufixo}`, import.meta.url).href);

  for (const callback of globalThis.document.listeners.DOMContentLoaded ?? []) {
    await callback();
  }
}

async function carregarPagina(nome) {
  const sufixo = `${Date.now()}-${Math.random()}`;
  await import(new URL(`../public/js/usuario/layout-doador.js?teste=${sufixo}`, import.meta.url).href);
  await import(new URL(`../public/js/usuario/ui.js?teste=${sufixo}`, import.meta.url).href);
  await import(new URL(`../public/js/usuario/${nome}.js?teste=${sufixo}`, import.meta.url).href);

  for (const callback of globalThis.document.listeners.DOMContentLoaded ?? []) {
    await callback();
  }
}

function esperar() {
  return new Promise((resolve) => setImmediate(resolve));
}

function buscarClasse(elemento, classe) {
  if (elemento.className?.includes(classe)) {
    return elemento;
  }

  for (const filho of elemento.children ?? []) {
    const encontrado = buscarClasse(filho, classe);
    if (encontrado) {
      return encontrado;
    }
  }

  return null;
}

function carregarBibliotecaQr() {
  const contexto = { console };
  contexto.globalThis = contexto;
  contexto.window = contexto;
  vm.createContext(contexto);
  vm.runInContext(
    readFileSync(new URL('../public/js/usuario/vendor/qrcode.min.js', import.meta.url), 'utf8'),
    contexto,
  );

  return contexto.qrcode;
}

function instalarQrReal() {
  const qrOriginal = carregarBibliotecaQr();
  const dados = [];
  globalThis.qrcode = (...argumentos) => {
    const qr = qrOriginal(...argumentos);
    const addDataOriginal = qr.addData.bind(qr);
    qr.addData = (valor) => {
      dados.push(valor);

      return addDataOriginal(valor);
    };

    return qr;
  };

  return dados;
}

function canvasFake(registro) {
  return {
    style: {},
    width: 0,
    height: 0,
    getContext: () => ({
      fillStyle: '',
      setTransform(...valores) {
        registro.transformacoes.push(valores);
      },
      fillRect(x, y, largura, altura) {
        registro.retangulos.push({ x, y, largura, altura, cor: this.fillStyle });
      },
    }),
  };
}

test('cadastro envia dados mapeados e abre o login', async () => {
  const amb = ambiente({
    elementos: {
      'cadastro-form': {},
      nome: { value: 'Jesse Pinkman' },
      email: { value: 'jesse@email.com' },
      cpf: { value: '529.982.247-25' },
      'data-nascimento': { value: '24/09/1984' },
      'tipo-sanguineo': { value: 'O-' },
      senha: { value: 'Senha@123' },
      'confirmar-senha': { value: 'Senha@123' },
      telefone: { value: '(11) 98765-4321' },
      genero: {},
      terms: { checked: true },
    },
    respostas: [respostaJson({ data: { nome_doador: 'Jesse Pinkman' } }, 201)],
  });
  amb.elemento('genero').dataset.value = 'masculino';
  amb.registrarSeletor('.segmented__option.is-active', ['genero']);

  await carregarPagina('cadastro');
  amb.elemento('cadastro-form').dispatch('submit');
  await esperar();

  const [url, init] = amb.chamadas.fetch[0];
  const corpo = JSON.parse(init.body);
  assert.equal(url, '/api/v1/doador/cadastro');
  assert.equal(corpo.nome_doador, 'Jesse Pinkman');
  assert.equal(corpo.data_nasc_doador, '1984-09-24');
  assert.equal(corpo.sexo_doador, 'M');
  assert.equal(corpo.aceite_termos, true);
  assert.equal(corpo.senha_doador_confirmation, 'Senha@123');
  assert.equal(globalThis.window.location.href, 'login.html?cadastro=ok');
});

test('login revela mensagem de cadastro concluido e limpa a query', async () => {
  const amb = ambiente({
    elementos: {
      'login-form': {},
      'cpf-telefone': { value: '(11) 98765-4321' },
      senha: { value: 'Senha@123' },
      'cadastro-sucesso': { hidden: true },
    },
    search: '?cadastro=ok',
  });

  await carregarPagina('login');

  assert.equal(amb.elemento('cadastro-sucesso').hidden, false);
  assert.deepEqual(amb.chamadas.redirecionamentos, ['login.html']);
});

test('login envia identificador e abre a confirmacao', async () => {
  const amb = ambiente({
    elementos: {
      'login-form': {},
      'cpf-telefone': { value: '(11) 98765-4321' },
      senha: { value: 'Senha@123' },
    },
    respostas: [respostaJson({ data: { destino: '***@email.com' } })],
  });

  await carregarPagina('login');
  amb.elemento('login-form').dispatch('submit');
  await esperar();

  const [url, init] = amb.chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/login');
  assert.deepEqual(JSON.parse(init.body), {
    identificador: '(11) 98765-4321',
    senha_doador: 'Senha@123',
  });
  assert.equal(globalThis.window.location.href, 'confirmacao.html');
});

test('login mostra o erro no identificador inválido e permite corrigir e enviar', async () => {
  const amb = ambiente({
    elementos: { 'cpf-telefone': { value: '123' }, senha: { value: 'Senha@123' } },
  });
  await carregarPagina('login');
  const form = amb.elemento('login-form');
  const identificador = amb.elemento('cpf-telefone');
  const erro = amb.elemento('erro-cpf-telefone');

  form.dispatch('submit');
  await esperar();
  assert.equal(amb.chamadas.fetch.length, 0);
  assert.equal(erro.hidden, false);
  assert.equal(identificador.getAttribute('aria-describedby'), erro.id);
  assert.equal(erro.textContent, 'Informe um CPF ou telefone válido.');

  identificador.value = '52998224725';
  identificador.dispatch('input');
  form.dispatch('submit');
  await esperar();
  assert.equal(erro.hidden, true);
  assert.equal(amb.chamadas.fetch.length, 1);
  assert.equal(globalThis.window.location.href, 'confirmacao.html');
});

test('confirmacao envia o codigo de seis digitos', async () => {
  const amb = ambiente({
    elementos: {
      'confirmacao-form': {},
      digito1: { value: '1' },
      digito2: { value: '2' },
      digito3: { value: '3' },
      digito4: { value: '4' },
      digito5: { value: '5' },
      digito6: { value: '6' },
      'resend-code': {},
      'voltar-link': {},
      'erro-codigo': {},
    },
    respostas: [respostaJson({ data: { nome_doador: 'Jesse Pinkman' } })],
  });
  amb.registrarSeletor('.code-input', ['digito1', 'digito2', 'digito3', 'digito4', 'digito5', 'digito6']);

  await carregarPagina('confirmacao');
  amb.elemento('confirmacao-form').dispatch('submit');
  await esperar();

  const [url, init] = amb.chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/login/codigo');
  assert.deepEqual(JSON.parse(init.body), { codigo: '123456' });
  assert.equal(globalThis.window.location.href, 'dashboard.html');
});

test('confirmacao reenvia o codigo', async () => {
  const amb = ambiente({
    elementos: {
      'confirmacao-form': {},
      digito1: {},
      digito2: {},
      digito3: {},
      digito4: {},
      digito5: {},
      digito6: {},
      'resend-code': {},
      'voltar-link': {},
      'erro-codigo': {},
    },
    respostas: [respostaJson({ data: { destino: '***@email.com' } })],
  });
  amb.registrarSeletor('.code-input', ['digito1', 'digito2', 'digito3', 'digito4', 'digito5', 'digito6']);

  await carregarPagina('confirmacao');
  amb.elemento('resend-code').click();
  await esperar();

  const [url] = amb.chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/login/codigo/reenviar');
});

test('confirmacao exige seis dígitos e preserva zeros iniciais', async () => {
  const campos = ['codigo-1', 'codigo-2', 'codigo-3', 'codigo-4', 'codigo-5', 'codigo-6'];
  const amb = ambiente({ seletores: { '.code-input': campos } });
  await carregarPagina('confirmacao');
  const form = amb.elemento('confirmacao-form');
  campos.forEach((id, indice) => {
    const campo = amb.elemento(id);
    campo.value = '00004a'[indice];
    campo.dispatch('input');
  });
  form.dispatch('submit');
  assert.equal(amb.chamadas.fetch.length, 0);
  assert.equal(amb.elemento('erro-codigo').hidden, false);

  amb.elemento('codigo-6').value = '2';
  form.dispatch('submit');
  await esperar();

  const [url, opcoes] = amb.chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/login/codigo');
  assert.deepEqual(JSON.parse(opcoes.body), { codigo: '000042' });
  assert.equal(globalThis.window.location.href, 'dashboard.html');
});

test('recuperar senha envia o e-mail e inicia a contagem', async () => {
  const amb = ambiente({
    elementos: {
      'recuperar-senha-form': {},
      email: { value: 'jesse@email.com' },
      'submit-button': {},
      'resend-section': {},
      'resend-button': {},
      'resend-countdown': {},
    },
    respostas: [respostaJson({ message: 'Se o e-mail estiver cadastrado.' })],
  });

  await carregarPagina('recuperar-senha');
  amb.elemento('recuperar-senha-form').dispatch('submit');
  await esperar();

  const [url, init] = amb.chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/senha/esqueci');
  assert.deepEqual(JSON.parse(init.body), { email_doador: 'jesse@email.com' });
  assert.equal(amb.elemento('submit-button').disabled, true);
  assert.equal(amb.elemento('resend-section').hidden, false);
  assert.equal(amb.elemento('resend-countdown').textContent, '60');
});

test('nova senha envia token, e-mail e senha', async () => {
  const amb = ambiente({
    elementos: {
      'nova-senha-form': {},
      'nova-senha': { value: 'Senha@123' },
      'confirmar-nova-senha': { value: 'Senha@123' },
    },
    search: '?email=jesse%40email.com&token=abc123',
    respostas: [respostaJson({ message: 'Senha redefinida com sucesso.' })],
  });

  await carregarPagina('nova-senha');
  amb.elemento('nova-senha-form').dispatch('submit');
  await esperar();

  const [url, init] = amb.chamadas.fetch[0];
  assert.equal(url, '/api/v1/doador/senha/redefinir');
  assert.deepEqual(JSON.parse(init.body), {
    email_doador: 'jesse@email.com',
    token: 'abc123',
    senha_doador: 'Senha@123',
    senha_doador_confirmation: 'Senha@123',
  });
  assert.equal(globalThis.window.location.href, 'login.html');
});

test('conta carrega perfil e envia email, senha e encerramento', async () => {
  const amb = ambiente({
    elementos: {
      fullName: {},
      emailField: { disabled: true, value: '' },
      phoneField: { disabled: true, value: '' },
      passwordField: { value: '' },
      sexoField: { value: '', disabled: true },
      nascimentoField: { value: '', disabled: true },
      'senha-hint': {},
      'senhaAtualDados': { value: 'Senha@123' },
      'senhaExclusao': { value: 'Senha@123' },
      alterarEmail: { dataset: { target: 'emailField' } },
      alterarTelefone: { dataset: { target: 'phoneField' } },
      saveBtn: {},
      changePasswordBtn: {},
      passwordOverlay: {},
      passwordClose: {},
      currentPass: { value: 'Senha@123' },
      newPass: { value: 'Nova@123' },
      confirmPass: { value: 'Nova@123' },
      savePasswordBtn: {},
      deleteAccountBtn: {},
      deleteOverlay: {},
      deleteClose: {},
      cancelDelete: {},
      confirmDelete: {},
      toast: {},
      photoEditBtn: {},
      editPhotoLink: {},
      profileImg: {},
      removerFoto: { hidden: false },
      alertaToggle: { checked: true, dataset: { key: 'alertas_hemocentros' } },
      lembretesToggle: { checked: true, dataset: { key: 'lembretes_agendamento' } },
      campanhasToggle: { checked: false, dataset: { key: 'campanhas_urgentes' } },
      novidadesToggle: { checked: true, dataset: { key: 'novidades' } },
    },
    seletores: {
      '.btn-alterar': ['alterarEmail', 'alterarTelefone'],
      '.switch input': ['alertaToggle', 'lembretesToggle', 'campanhasToggle', 'novidadesToggle'],
      '.user span': ['saudacao'],
      '.user img.avatar': ['avatarNav'],
      '.logo img': ['logoNav'],
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', email_doador: 'jesse@email.com', fone_doador: '(11) 98765-4321', tipo_sanguineo: 'O-', sexo_doador: 'Masculino', data_nasc_doador: '1984-09-24', tem_foto: false, dias_desde_ultima_alteracao_senha: null } }),
      respostaJson({ data: { email_doador: 'novo@email.com' } }),
      respostaJson({ message: 'Senha alterada com sucesso.' }),
      respostaJson({ message: 'Conta encerrada com sucesso.' }),
    ],
  });

  await carregarPagina('conta');

  assert.equal(amb.chamadas.fetch[0][0], '/api/v1/doador/perfil');
  assert.equal(amb.chamadas.fetch.filter(([url]) => url === '/api/v1/doador/perfil').length, 1);
  assert.equal(amb.elemento('fullName').value, 'Jesse Pinkman');
  assert.ok(amb.elemento('passwordField').value.length >= 8);
  assert.equal(amb.elemento('sexoField').value, 'Masculino');
  assert.equal(amb.elemento('nascimentoField').value, '24/09/1984');
  assert.equal(amb.elemento('senha-hint').textContent, 'Senha nunca alterada');
  assert.equal(amb.elemento('profileImg').hidden, false);
  assert.match(amb.elemento('profileImg').src, /^data:image\/svg\+xml/);
  assert.equal(amb.elemento('removerFoto').hidden, true);
  assert.ok(String(amb.elemento('saudacao').textContent).includes('Jesse'));
  assert.match(amb.elemento('avatarNav').src, /^data:image\/svg\+xml/);
  assert.equal(amb.elemento('logoNav').src, '/assets/logo.png');

  amb.elemento('emailField').value = 'novo@email.com';
  amb.elemento('alterarEmail').click();
  amb.elemento('alterarEmail').click();
  await esperar();

  assert.equal(amb.chamadas.fetch[1][0], '/api/v1/doador/perfil/email');
  assert.deepEqual(JSON.parse(amb.chamadas.fetch[1][1].body), {
    email_doador: 'novo@email.com',
    senha_atual: 'Senha@123',
  });

  amb.elemento('savePasswordBtn').click();
  await esperar();
  assert.equal(amb.chamadas.fetch[2][0], '/api/v1/doador/perfil/senha');
  assert.deepEqual(JSON.parse(amb.chamadas.fetch[2][1].body), {
    senha_atual: 'Senha@123',
    senha_doador: 'Nova@123',
    senha_doador_confirmation: 'Nova@123',
  });

  amb.elemento('confirmDelete').click();
  await esperar();
  assert.equal(amb.chamadas.fetch[3][0], '/api/v1/doador/conta');
  assert.deepEqual(JSON.parse(amb.chamadas.fetch[3][1].body), { senha_atual: 'Senha@123' });
});

test('conta envia foto e atualiza avatar sem servico externo', async () => {
  const amb = ambiente({
    elementos: {
      photoEditBtn: {},
      editPhotoLink: {},
      fotoInput: { files: [] },
      profileImg: { hidden: true, src: '' },
      toast: {},
    },
    respostas: [
      respostaJson({ data: { tem_foto: false } }),
      respostaJson({ data: { tem_foto: true } }),
    ],
  });
  const aberturas = [];
  amb.elemento('fotoInput').click = () => aberturas.push(true);

  await carregarPagina('conta');
  amb.elemento('photoEditBtn').click();
  const arquivo = new File(['conteudo'], 'foto.jpg', { type: 'image/jpeg' });
  amb.elemento('fotoInput').files = [arquivo];
  amb.elemento('fotoInput').dispatch('change');
  await esperar();

  assert.deepEqual(aberturas, [true]);
  const [url, init] = amb.chamadas.fetch[1];
  assert.equal(url, '/api/v1/doador/perfil/foto');
  assert.equal(init.method, 'POST');
  assert.ok(init.body instanceof FormData);
  assert.equal(init.body.get('foto')?.name, 'foto.jpg');
  assert.match(amb.elemento('profileImg').src, /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);
  assert.equal(amb.elemento('profileImg').hidden, false);
});

test('conta remove foto do perfil', async () => {
  const amb = ambiente({
    elementos: {
      removerFoto: { hidden: false },
      profileImg: { hidden: false, src: '/api/v1/doador/perfil/foto' },
      toast: {},
    },
    respostas: [
      respostaJson({ data: { tem_foto: true } }),
      respostaJson({ message: 'Foto removida.' }),
    ],
  });

  await carregarPagina('conta');
  assert.equal(amb.elemento('removerFoto').hidden, false);
  amb.elemento('removerFoto').click();
  await esperar();

  assert.equal(amb.chamadas.fetch[1][0], '/api/v1/doador/perfil/foto');
  assert.equal(amb.chamadas.fetch[1][1].method, 'DELETE');
  assert.equal(amb.elemento('profileImg').hidden, false);
  assert.match(amb.elemento('profileImg').src, /^data:image\/svg\+xml/);
  assert.equal(amb.elemento('removerFoto').hidden, true);
});

test('conta encerra sessao e abre o login', async () => {
  const amb = ambiente({
    elementos: {
      logoutBtn: {},
      toast: {},
    },
    respostas: [
      respostaJson({ data: {} }),
      respostaJson({ message: 'Sessão encerrada.' }),
    ],
  });

  await carregarPagina('conta');
  amb.elemento('logoutBtn').click();
  await esperar();

  assert.equal(amb.chamadas.fetch[1][0], '/api/v1/doador/logout');
  assert.equal(amb.chamadas.fetch[1][1].method, 'POST');
  assert.equal(globalThis.window.location.href, 'login.html');
});

test('pedidos renderiza pedidos de doacao da API', async () => {
  const amb = ambiente({
    elementos: {
      'pedidos-grid': {},
      'pedidos-total': {},
      'pedidos-criticos': {},
      'pedidos-vazio': { hidden: false },
      'load-more': { hidden: false },
    },
    seletores: {
      '.user span': ['saudacao'],
      '.user img.avatar': ['avatarNav'],
      '.logo img': ['logoNav'],
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: false } }),
      respostaJson({
      data: [{
        id: 1,
        tipo: 'pedido_doacao',
        titulo: 'Pedido de doação',
        mensagem: 'Precisamos de doadores O-.',
        dados: {
          instituicao: 'Hemocentro Central',
          urgencia: 'critico',
          tipo_sanguineo: 'O-',
          motivo: 'Cirurgia cardíaca',
          cidade: 'Guarulhos',
          uf: 'SP',
          meta_doadores: 15,
          doadores_atuais: 8,
        },
      }],
      meta: { total: 1, criticos: 1, current_page: 1, last_page: 1 },
      meta_resumo: { total: 1, criticos: 1 },
    })],
  });

  await carregarPagina('pedidos');

  const cartao = amb.elemento('pedidos-grid').children[0];
  const progresso = buscarClasse(cartao, 'pedido-card__progress-fill');
  assert.equal(amb.chamadas.fetch[0][0], '/api/v1/doador/perfil');
  assert.equal(amb.chamadas.fetch[1][0], '/api/v1/doador/notificacoes?tipo=pedido_doacao&per_page=10');
  assert.ok(String(amb.elemento('saudacao').textContent).includes('Jesse'));
  assert.match(amb.elemento('avatarNav').src, /^data:image\/svg\+xml/);
  assert.equal(amb.elemento('pedidos-total').textContent, '1');
  assert.equal(amb.elemento('pedidos-criticos').textContent, '1');
  assert.ok(cartao.textContent.includes('Pedido de doação'));
  assert.ok(cartao.textContent.includes('Hemocentro Central'));
  assert.ok(cartao.textContent.includes('Cirurgia cardíaca'));
  assert.equal(progresso.dataset.percent, '53');
  assert.ok(amb.chamadas.observados.includes(progresso));
  assert.equal(amb.elemento('pedidos-vazio').hidden, true);
  assert.equal(amb.elemento('load-more').hidden, true);
});

test('pedidos carrega mais paginas e esconde o botao na ultima', async () => {
  const amb = ambiente({
    elementos: {
      'pedidos-grid': {},
      'pedidos-total': {},
      'pedidos-criticos': {},
      'pedidos-vazio': { hidden: false },
      'load-more': { hidden: false },
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: false } }),
      respostaJson({
        data: [{ id: 1, tipo: 'pedido_doacao', titulo: 'Pedido um', dados: { instituicao: 'Hemocentro A' } }],
        meta: { total: 2, criticos: 0, current_page: 1, last_page: 2 },
      }),
      respostaJson({
        data: [{ id: 2, tipo: 'pedido_doacao', titulo: 'Pedido dois', dados: { instituicao: 'Hemocentro B' } }],
        meta: { total: 2, criticos: 0, current_page: 2, last_page: 2 },
      }),
    ],
  });

  await carregarPagina('pedidos');
  assert.equal(amb.elemento('load-more').hidden, false);

  amb.elemento('load-more').click();
  await esperar();

  assert.equal(amb.chamadas.fetch[2][0], '/api/v1/doador/notificacoes?tipo=pedido_doacao&per_page=10&page=2');
  assert.equal(amb.elemento('pedidos-grid').children.length, 2);
  assert.equal(amb.elemento('load-more').hidden, true);
});

test('pedidos mostra estado vazio quando nao ha pedidos', async () => {
  const amb = ambiente({
    elementos: {
      'pedidos-grid': {},
      'pedidos-total': {},
      'pedidos-criticos': {},
      'pedidos-vazio': { hidden: false },
      'load-more': { hidden: false },
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: false } }),
      respostaJson({ data: [], meta: { total: 0, criticos: 0, current_page: 1, last_page: 1 } }),
    ],
  });

  await carregarPagina('pedidos');

  assert.equal(amb.elemento('pedidos-total').textContent, '0');
  assert.equal(amb.elemento('pedidos-vazio').hidden, false);
  assert.equal(amb.elemento('load-more').hidden, true);
});

test('dashboard renderiza os dados reais da API', async () => {
  const amb = ambiente({
    elementos: {
      'dash-nome': {},
      'dash-alerta': {},
      'dash-total': {},
      'dash-vidas': {},
      'dash-hemocentros': {},
      'dash-proxima': {},
      'campanhas-lista': {},
      'visitados-lista': {},
      'alertas-lista': {},
      'agendamento-card': { hidden: true },
      'agendamento-protocolo': {},
      'agendamento-hemocentro': {},
      'agendamento-data': {},
      'agendamento-status': {},
      'nao-lidas': {},
      'agendar-btn': {},
      'novo-agendamento-btn': {},
    },
    respostas: [respostaJson({
      data: {
        doador: { nome_doador: 'Jesse Pinkman', tipo_sanguineo: 'O-' },
        doacoes: { total: 12, vidas_impactadas: 48, hemocentros_visitados: 3, dias_desde_ultima: 92, pode_doar: true, proxima_data_elegivel: '2026-11-23' },
        proximo_agendamento: { protocolo: 'DV0001', hemocentro_nome: 'Hemocentro Leste', data_hora_agendamento: '2026-12-01T09:00:00', status: 'agendado' },
        hemocentros_visitados: [{ nome: 'Santa Casa', ultima_visita_em: '2026-07-15T00:00:00' }],
        campanhas_proximas: [{ titulo: 'Campanha Sangue Amigo', hemocentro: 'Hemocentro Central', local: 'Praça Central', data_hora: '2026-12-10T09:00:00', progresso: 45 }],
        alertas_criticos: [{ titulo: 'Estoque crítico O-', mensagem: 'Hemocentro precisa de doadores.' }],
        notificacoes_nao_lidas: 2,
      },
    })],
  });

  await carregarPagina('dashboard');

  const campanha = amb.elemento('campanhas-lista').children[0];
  const progresso = buscarClasse(campanha, 'campaign-card__progress-fill');
  const visitado = amb.elemento('visitados-lista').children[0];
  const alerta = amb.elemento('alertas-lista').children[0];

  assert.equal(amb.chamadas.fetch[0][0], '/api/v1/doador/dashboard');
  assert.equal(amb.elemento('dash-nome').textContent, 'Jesse');
  assert.equal(amb.elemento('dash-alerta').textContent, 'Você já pode doar novamente. Fazem 92 dias desde sua última doação.');
  assert.equal(amb.elemento('dash-total').textContent, '12');
  assert.equal(amb.elemento('dash-vidas').textContent, '48');
  assert.equal(amb.elemento('dash-hemocentros').textContent, '3');
  assert.equal(amb.elemento('dash-proxima').textContent, '01/12 às 09:00');
  assert.equal(amb.elemento('agendamento-protocolo').textContent, 'Protocolo: DV0001');
  assert.equal(amb.elemento('agendamento-hemocentro').textContent, 'Hemocentro Leste');
  assert.equal(amb.elemento('agendamento-card').hidden, false);
  assert.equal(amb.elemento('nao-lidas').textContent, '2');
  assert.ok(buscarClasse(campanha, 'campaign-card__image-wrapper'));
  assert.equal(progresso.dataset.percent, '45');
  assert.ok(amb.chamadas.observados.includes(progresso));
  assert.ok(buscarClasse(visitado, 'visited-item'));
  assert.ok(buscarClasse(alerta, 'alert-item'));
});

test('dashboard usa a proxima data elegivel quando nao ha agendamento', async () => {
  const amb = ambiente({
    elementos: {
      'dash-nome': {},
      'dash-alerta': {},
      'dash-total': {},
      'dash-vidas': {},
      'dash-hemocentros': {},
      'dash-proxima': {},
      'campanhas-lista': {},
      'visitados-lista': {},
      'alertas-lista': {},
      'agendamento-card': { hidden: false },
      'agendamento-protocolo': {},
      'agendamento-hemocentro': {},
      'agendamento-data': {},
      'agendamento-status': {},
      'nao-lidas': {},
    },
    respostas: [respostaJson({
      data: {
        doador: { nome_doador: 'Jesse Pinkman' },
        doacoes: { total: 1, vidas_impactadas: 4, hemocentros_visitados: 1, dias_desde_ultima: 30, pode_doar: false, proxima_data_elegivel: '2026-12-23' },
        proximo_agendamento: null,
      },
    })],
  });

  await carregarPagina('dashboard');

  assert.equal(amb.elemento('dash-alerta').textContent, 'Próxima data elegível: 23/12.');
  assert.equal(amb.elemento('dash-proxima').textContent, '23/12');
  assert.equal(amb.elemento('agendamento-card').hidden, true);
  assert.equal(amb.elemento('agendamento-protocolo').textContent, '');
});

test('caderneta desenha QR local em canvas com a biblioteca real', async () => {
  const registro = { retangulos: [], transformacoes: [] };
  const amb = ambiente({
    elementos: {
      'id-nome': {},
      'id-tipo': {},
      'id-genero': {},
      'id-nascimento': {},
      'id-doacoes': {},
      'id-dias': {},
      'id-qr': {},
      'caderneta-lista': {},
      'qr-canvas': canvasFake(registro),
      'qr-retry': { hidden: true },
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', tipo_sanguineo: 'O-', sexo_doador: 'Masculino', data_nasc_doador: '1984-09-24', total_doacoes: 12, dias_desde_ultima: 45 } }),
      respostaJson({ data: [{ id: 1, data_hora_coleta: '2026-10-01T10:00:00', hemocentro: { nome: 'Santa Casa' } }] }),
      respostaJson({ data: { token: 'token-opaco', expira_em: '2026-11-23T12:00:00Z', validade_segundos: 300 } }),
    ],
  });

  const dadosQr = instalarQrReal();
  const tempos = [];
  globalThis.window.setTimeout = (callback, milissegundos) => {
    tempos.push(milissegundos);

    return 1;
  };

  await carregarPagina('caderneta');

  const canvas = amb.elemento('qr-canvas');
  assert.equal(amb.chamadas.fetch[0][0], '/api/v1/doador/caderneta/resumo');
  assert.equal(amb.chamadas.fetch[1][0], '/api/v1/doador/caderneta?apenas_doacoes=true');
  assert.equal(amb.chamadas.fetch[2][0], '/api/v1/doador/qr');
  assert.equal(amb.elemento('id-nome').textContent, 'Jesse Pinkman');
  assert.equal(amb.elemento('id-doacoes').textContent, '12');
  assert.ok(String(amb.elemento('id-qr').textContent).includes('5 min'));
  assert.equal(amb.elemento('qr-retry').hidden, true);
  assert.deepEqual(dadosQr, ['token-opaco']);
  assert.deepEqual(tempos, [270000]);
  assert.ok(canvas.width > 0);
  assert.equal(canvas.width, canvas.height);
  assert.equal(registro.retangulos[0].cor, '#ffffff');
  assert.ok(registro.retangulos.filter((retangulo) => retangulo.cor === '#000000').length > 50);
  assert.ok(registro.retangulos.some((retangulo) => retangulo.cor === '#000000' && retangulo.x >= 16 && retangulo.y >= 16));
});

test('caderneta mostra erro generico e tenta novamente', async () => {
  const registro = { retangulos: [], transformacoes: [] };
  const amb = ambiente({
    elementos: {
      'id-qr': {},
      'qr-canvas': canvasFake(registro),
      'qr-retry': { hidden: true },
    },
    respostas: [
      respostaJson({ data: {} }),
      respostaJson({ data: {} }),
      respostaJson({ data: {} }),
    ],
  });
  const dadosQr = instalarQrReal();
  globalThis.window.setTimeout = () => 1;

  await carregarPagina('caderneta');

  assert.ok(String(amb.elemento('id-qr').textContent).includes('QR Code'));
  assert.equal(amb.elemento('qr-retry').hidden, false);
  assert.deepEqual(dadosQr, []);

  amb.chamadas.respostas.push(respostaJson({ data: { token: 'novo-token', validade_segundos: 300 } }));
  amb.elemento('qr-retry').click();
  await esperar();

  assert.equal(amb.chamadas.fetch[3][0], '/api/v1/doador/qr');
  assert.ok(String(amb.elemento('id-qr').textContent).includes('5 min'));
  assert.equal(amb.elemento('qr-retry').hidden, true);
  assert.deepEqual(dadosQr, ['novo-token']);
});

test('caderneta renova ao voltar para aba e limpa timer ao sair', async () => {
  const registro = { retangulos: [], transformacoes: [] };
  const amb = ambiente({
    elementos: {
      'id-qr': {},
      'qr-canvas': canvasFake(registro),
      'qr-retry': { hidden: true },
    },
    respostas: [
      respostaJson({ data: {} }),
      respostaJson({ data: {} }),
      respostaJson({ data: { token: 'token-um', validade_segundos: 300 } }),
    ],
  });
  instalarQrReal();

  const tempos = [];
  const limpezas = [];
  const eventos = {};
  let proximoId = 1;
  globalThis.window.devicePixelRatio = 2;
  globalThis.window.setTimeout = (callback, milissegundos) => {
    tempos.push(milissegundos);

    return proximoId++;
  };
  globalThis.window.clearTimeout = (id) => limpezas.push(id);
  globalThis.window.addEventListener = (tipo, callback) => {
    (eventos[tipo] ||= []).push(callback);
  };

  await carregarPagina('caderneta');
  globalThis.document.hidden = false;
  amb.chamadas.respostas.push(respostaJson({ data: { token: 'token-dois', validade_segundos: 300 } }));
  globalThis.document.listeners.visibilitychange.forEach((callback) => callback());
  await esperar();
  eventos.pagehide.forEach((callback) => callback());

  assert.equal(amb.chamadas.fetch[3][0], '/api/v1/doador/qr');
  assert.deepEqual(tempos, [270000, 270000]);
  assert.deepEqual(registro.transformacoes[0], [2, 0, 0, 2, 0, 0]);
  assert.deepEqual(limpezas, [1, 2]);
});

test('conta sem foto mostra avatar de iniciais sempre visivel', async () => {
  const amb = ambiente({
    elementos: {
      profileImg: { hidden: true, src: '' },
      removerFoto: { hidden: false },
      toast: {},
    },
    respostas: [respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: false } })],
  });
  const fallback = amb.elemento('avatarFallback');
  fallback.hidden = false;
  amb.elemento('profileImg').parentElement = {
    querySelector: (seletor) => (seletor === '[data-avatar-fallback-icon]' ? fallback : null),
  };

  await carregarPagina('conta');

  const imagem = amb.elemento('profileImg');
  assert.equal(imagem.hidden, false);
  assert.match(imagem.src, /^data:image\/svg\+xml/);
  assert.match(decodeURIComponent(imagem.src), />JP</);
  assert.equal(fallback.hidden, true);
  assert.equal(amb.elemento('removerFoto').hidden, true);
});

test('conta com foto usa endpoint autorizado com cache buster', async () => {
  const amb = ambiente({
    elementos: {
      profileImg: { hidden: true, src: '' },
      removerFoto: { hidden: false },
      toast: {},
    },
    respostas: [respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: true } })],
  });

  await carregarPagina('conta');

  assert.equal(amb.elemento('profileImg').hidden, false);
  assert.match(amb.elemento('profileImg').src, /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);
  assert.equal(amb.elemento('removerFoto').hidden, false);
});

test('conta mostra iniciais quando o perfil falha', async () => {
  const amb = ambiente({
    elementos: {
      profileImg: { hidden: true, src: '' },
      removerFoto: { hidden: false },
      fullName: { value: '' },
      profileName: { textContent: '' },
    },
    respostas: [respostaJson({ message: 'Não autorizado.' }, 401)],
  });

  await carregarPagina('conta');

  assert.equal(amb.elemento('profileImg').hidden, false);
  assert.match(amb.elemento('profileImg').src, /^data:image\/svg\+xml/);
  assert.equal(amb.elemento('removerFoto').hidden, true);
});

test('css e markup do avatar nao dependem de(img hidden) nem pseudo elemento', () => {
  const css = readFileSync(new URL('../public/css/usuario/conta.css', import.meta.url), 'utf8');
  const view = readFileSync(new URL('../resources/views/usuario/conta.blade.php', import.meta.url), 'utf8');
  const bloco = css.match(/\.profile-photo\s*\{[^}]*\}/)?.[0] ?? '';

  assert.match(bloco, /position:\s*relative/);
  assert.match(bloco, /width:\s*84px/);
  assert.match(bloco, /height:\s*84px/);
  assert.ok(!/(^|\n)\s*img\[hidden\]\s*\{/.test(css));
  assert.equal(css.includes('.profile-photo:has('), false);
  assert.equal(view.includes('src=""'), false);
});

test('conta usa o mesmo visual cinza em todos os campos e senha atual com icone', () => {
  const view = readFileSync(new URL('../resources/views/usuario/conta.blade.php', import.meta.url), 'utf8');
  const css = readFileSync(new URL('../public/css/usuario/conta.css', import.meta.url), 'utf8');
  const senhaAtual = view.match(/<label for="senhaAtualDados">[\s\S]*?<\/div>/)?.[0] ?? '';

  assert.match(senhaAtual, /class="input-with-btn"/);
  assert.match(senhaAtual, /ph ph-lock-simple/);
  assert.equal(senhaAtual.includes('btn-alterar'), false);
  assert.equal(css.includes('.field input:not(:disabled) {'), false);
  assert.match(css, /\.field \.input-with-btn input:not\(:disabled\)/);
  assert.match(css, /\.input-with-btn:focus-within/);
  assert.match(css, /background:\s*var\(--color-bg\)/);
  assert.match(css, /min-height:\s*44px/);

  for (const id of ['fullName', 'sexoField', 'nascimentoField', 'emailField', 'phoneField', 'senhaAtualDados', 'passwordField']) {
    assert.match(view, new RegExp(`<label for="${id}">`));
  }
  for (const chave of ['alertas_hemocentros', 'lembretes_agendamento', 'campanhas_urgentes', 'novidades']) {
    assert.match(view, new RegExp(`data-key="${chave}" aria-labelledby="`));
  }
  assert.match(css, /\.switch input:focus-visible \+ \.slider/);
});

test('modais da conta sao acessiveis e fecham com Escape', async () => {
  const amb = ambiente({
    elementos: {
      passwordOverlay: {},
      passwordClose: {},
      currentPass: {},
      passwordField: {},
      deleteOverlay: {},
      deleteClose: {},
      deleteAccountBtn: {},
      senhaExclusao: {},
    },
    respostas: [respostaJson({ data: { tem_foto: false } })],
  });

  await carregarPagina('conta');

  const view = readFileSync(new URL('../resources/views/usuario/conta.blade.php', import.meta.url), 'utf8');
  const senhaModal = view.match(/<div class="overlay" id="passwordOverlay"[\s\S]*?<\/div>\s*<\/div>/)?.[0] ?? '';
  const exclusaoModal = view.match(/<div class="overlay" id="deleteOverlay"[\s\S]*?<\/div>\s*<\/div>/)?.[0] ?? '';

  assert.match(senhaModal, /role="dialog"/);
  assert.match(senhaModal, /aria-modal="true"/);
  assert.match(senhaModal, /aria-labelledby="senhaModalTitulo"/);
  assert.match(exclusaoModal, /role="dialog"/);
  assert.match(exclusaoModal, /aria-modal="true"/);
  assert.match(view, /<button class="close" id="passwordClose" aria-label="Fechar"/);
  assert.match(view, /<button class="close" id="deleteClose" aria-label="Fechar"/);
  assert.match(view, /<label for="currentPass">Senha atual<\/label>/);
  assert.match(view, /<label for="newPass">Nova senha<\/label>/);
  assert.match(view, /<label for="confirmPass">Confirmar nova senha<\/label>/);

  amb.elemento('passwordOverlay').classList.add('show');
  for (const callback of amb.documento.listeners.keydown ?? []) {
    callback({ key: 'Escape' });
  }
  assert.equal(amb.elemento('passwordOverlay').classList.contains('show'), false);
});

test('conta exibe data e telefone formatados e salva telefone com digitos', async () => {
  const amb = ambiente({
    elementos: {
      fullName: {},
      emailField: { disabled: true },
      phoneField: { disabled: true },
      passwordField: {},
      sexoField: {},
      nascimentoField: {},
      'senha-hint': {},
      'senhaAtualDados': { value: 'Senha@123' },
      alterarTelefone: { dataset: { target: 'phoneField' } },
      toast: {},
      profileImg: {},
      removerFoto: {},
    },
    seletores: {
      '.btn-alterar': ['alterarTelefone'],
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', fone_doador: '11963205711', data_nasc_doador: '2008-05-21' } }),
      respostaJson({ data: { fone_doador: '11999998888' } }),
    ],
  });

  await carregarPagina('conta');

  assert.equal(amb.elemento('nascimentoField').value, '21/05/2008');
  assert.equal(amb.elemento('phoneField').value, '(11) 96320-5711');

  amb.elemento('phoneField').value = '(11) 99999-8888';
  amb.elemento('phoneField').dispatch('input');
  assert.equal(amb.elemento('phoneField').value, '(11) 99999-8888');

  amb.elemento('alterarTelefone').click();
  amb.elemento('alterarTelefone').click();
  await esperar();

  assert.deepEqual(JSON.parse(amb.chamadas.fetch[1][1].body), {
    fone_doador: '11999998888',
    senha_atual: 'Senha@123',
  });
});

test('sair da conta usa a mesma base visual de encerrar conta', () => {
  const view = readFileSync(new URL('../resources/views/usuario/conta.blade.php', import.meta.url), 'utf8');
  const css = readFileSync(new URL('../public/css/usuario/conta.css', import.meta.url), 'utf8');
  const logout = view.match(/<button[^>]*id="logoutBtn"[^>]*>[\s\S]*?<\/button>/)?.[0] ?? '';
  const encerrar = view.match(/<button[^>]*id="deleteAccountBtn"[^>]*>[\s\S]*?<\/button>/)?.[0] ?? '';
  const base = css.match(/\.btn-outline-action\s*\{[^}]*\}/)?.[0] ?? '';
  const hover = css.match(/\.btn-outline-action:hover\s*\{[^}]*\}/)?.[0] ?? '';

  assert.match(logout, /btn-outline-action/);
  assert.match(logout, /<i class="ph ph-sign-out"><\/i>\s*Sair da conta/);
  assert.match(encerrar, /btn-outline-action/);
  assert.match(encerrar, /ph ph-warning/);
  assert.match(base, /padding:\s*0\.85rem 1\.6rem/);
  assert.match(base, /font-size:\s*0\.9rem/);
  assert.match(base, /border:\s*1\.5px solid var\(--color-card-bg\)/);
  assert.match(base, /border-radius:\s*var\(--radius-pill\)/);
  assert.match(hover, /border-color:\s*var\(--color-primary\)/);
  assert.match(css, /\.bottom-actions button\s*\{[^}]*min-height/);
  assert.equal(css.includes('.btn-outline-danger'), false);
});

test('layout doador preenche saudacao avatar e logo com dados do perfil', async () => {
  const amb = ambiente({
    seletores: {
      '.user span': ['saudacao'],
      '.user img.avatar': ['avatarNav'],
      '.logo img': ['logoNav'],
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: false } }),
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: true } }),
    ],
  });

  await carregarLayout();
  assert.equal(amb.elemento('logoNav').src, '/assets/logo.png');

  await globalThis.LayoutDoador.carregarPerfil({ forcar: true });
  assert.equal(amb.chamadas.fetch[0][0], '/api/v1/doador/perfil');
  assert.ok(String(amb.elemento('saudacao').textContent).includes('Jesse'));
  assert.match(amb.elemento('avatarNav').src, /^data:image\/svg\+xml/);
  assert.match(decodeURIComponent(amb.elemento('avatarNav').src), />JP</);

  await globalThis.LayoutDoador.carregarPerfil({ forcar: true });
  assert.match(amb.elemento('avatarNav').src, /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);

  const codigo = readFileSync(new URL('../public/js/usuario/layout-doador.js', import.meta.url), 'utf8');
  assert.equal(/\.innerHTML\s*=/.test(codigo), false);
});

test('layout doador expoe helpers de avatar com cache buster', async () => {
  const amb = ambiente({ elementos: { avatar: {} } });

  await carregarLayout();

  const layout = globalThis.LayoutDoador;
  assert.match(layout.urlFotoComCache(), /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);

  layout.definirAvatar(amb.elemento('avatar'), 'Jesse Pinkman', false);
  assert.match(amb.elemento('avatar').src, /^data:image\/svg\+xml/);

  layout.definirAvatar(amb.elemento('avatar'), 'Jesse Pinkman', true);
  assert.match(amb.elemento('avatar').src, /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);

  amb.elemento('avatar').onerror();
  assert.match(amb.elemento('avatar').src, /^data:image\/svg\+xml/);
  assert.equal(amb.elemento('avatar').onerror, null);
});



test('caderneta usa nome e foto reais do doador na carteirinha', async () => {
  const registro = { retangulos: [], transformacoes: [] };
  const amb = ambiente({
    elementos: {
      'id-avatar': {},
      'qr-canvas': canvasFake(registro),
      'qr-retry': { hidden: true },
    },
    seletores: {
      '.user span': ['saudacao'],
      '.user img.avatar': ['avatarNav'],
      '.logo img': ['logoNav'],
    },
    respostas: [
      respostaJson({ data: { nome_doador: 'Jesse Pinkman', tem_foto: true, tipo_sanguineo: 'O-' } }),
      respostaJson({ data: [] }),
      respostaJson({ data: { token: 'token-opaco', validade_segundos: 300 } }),
    ],
  });
  instalarQrReal();
  globalThis.window.setTimeout = () => 1;

  await carregarPagina('caderneta');

  assert.equal(amb.elemento('id-nome').textContent, 'Jesse Pinkman');
  assert.match(amb.elemento('id-avatar').src, /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);
  assert.ok(String(amb.elemento('saudacao').textContent).includes('Jesse'));
  assert.match(amb.elemento('avatarNav').src, /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);
  assert.equal(amb.chamadas.fetch.length, 3);

  const view = readFileSync(new URL('../resources/views/usuario/caderneta.blade.php', import.meta.url), 'utf8');
  assert.equal(view.includes('images.unsplash.com'), false);
  assert.match(view, /id="id-avatar"/);
  assert.match(view, /js\/usuario\/layout-doador\.js/);
});

test('dashboard repassa nome e foto do perfil para o cabecalho', async () => {
  const amb = ambiente({
    seletores: {
      '.user span': ['saudacao'],
      '.user img.avatar': ['avatarNav'],
      '.logo img': ['logoNav'],
    },
    respostas: [
      respostaJson({ data: {
        doador: { nome_doador: 'Jesse Pinkman', tem_foto: true, tipo_sanguineo: 'O-' },
        doacoes: { pode_doar: true, dias_desde_ultima: null, total: 0 },
        proximo_agendamento: null,
        campanhas_proximas: [],
        hemocentros_visitados: [],
        alertas_criticos: [],
        notificacoes_nao_lidas: 0,
      } }),
    ],
  });

  await carregarPagina('dashboard');

  assert.equal(amb.chamadas.fetch.length, 1);
  assert.equal(amb.chamadas.fetch[0][0], '/api/v1/doador/dashboard');
  assert.ok(String(amb.elemento('saudacao').textContent).includes('Jesse'));
  assert.match(amb.elemento('avatarNav').src, /^\/api\/v1\/doador\/perfil\/foto\?t=\d+$/);
  assert.equal(amb.elemento('logoNav').src, '/assets/logo.png');
});

test('banner e logo das telas do doador sao locais e permitidos pela csp', () => {
  const css = readFileSync(new URL('../public/css/usuario/auth.css', import.meta.url), 'utf8');
  const homeCss = readFileSync(new URL('../public/css/usuario/home.css', import.meta.url), 'utf8');
  const homeView = readFileSync(new URL('../resources/views/usuario/index.blade.php', import.meta.url), 'utf8');
  const csp = readFileSync(new URL('../config/hemoglovida.php', import.meta.url), 'utf8');
  const banner = new URL('../public/assets/auth-banner.jpg', import.meta.url);

  assert.match(css, /background-image:\s*url\("\.\.\/\.\.\/assets\/auth-banner\.jpg"\)/);
  assert.equal(css.includes('images.unsplash.com'), false);
  assert.match(homeCss, /\.hero__bg img/);
  assert.match(homeView, /<img src="@assetv\('assets\/auth-banner\.jpg'\)"/);
  assert.equal(homeCss.includes('images.unsplash.com'), false);
  assert.equal(existsSync(banner), true);
  assert.deepEqual([...readFileSync(banner).subarray(0, 3)], [0xff, 0xd8, 0xff]);
  assert.match(csp, /csp_home[\s\S]*img-src 'self' data:/);
  assert.equal(csp.includes('images.unsplash.com'), false);
});

test('views de autenticacao estao em utf8 sem mojibake', () => {
  const nomes = ['confirmacao', 'recuperar-senha', 'nova-senha'];
  const views = nomes.map((nome) => readFileSync(new URL(`../resources/views/usuario/${nome}.blade.php`, import.meta.url), 'utf8'));

  views.forEach((view, indice) => {
    assert.equal(/[\u00C3\u00C2\uFFFD]/.test(view), false, `${nomes[indice]} contem mojibake`);
    assert.match(view, /<meta charset="UTF-8"/);
  });
  assert.match(views[0], /Confirmação de código/);
  assert.match(views[0], /Dígito 1/);
  assert.match(views[1], /Enviar instruções/);
  assert.match(views[2], /Mínimo de 8 caracteres/);
  assert.match(views[2], /placeholder="•{8}"/);
});

test('ui.js expoe helpers compartilhados de texto, valor, criacao, datas e progresso', async () => {
  const amb = ambiente({ elementos: { nome: {}, email: {}, barra: {}, raiz: {} } });
  await import(new URL(`../public/js/usuario/ui.js?teste=${Date.now()}`, import.meta.url).href);
  const ui = globalThis.UiDoador;

  ui.texto('nome', 'Jesse');
  ui.valor('email', 'jesse@email.com');
  const filho = ui.criar('span', 'badge', 'Crítico');

  assert.equal(amb.elemento('nome').textContent, 'Jesse');
  assert.equal(amb.elemento('email').value, 'jesse@email.com');
  assert.equal(filho.className, 'badge');
  assert.equal(filho.textContent, 'Crítico');
  assert.equal(ui.formatarDataCurta('2026-12-01'), '01/12');
  assert.equal(ui.formatarDataCurta('2026-12-01', true), '01/12/2026');
  assert.equal(ui.formatarDataCurta(''), '—');
  assert.equal(ui.formatarDataCurta('2026-12'), '—');
  assert.equal(ui.formatarDataHora('2026-12-01T09:00:00'), '01/12 às 09:00');
  assert.equal(ui.formatarDataHora('2026-12-01T09:00:00', true), '01/12/2026 às 09:00');
  assert.equal(ui.formatarDataHora('2026-12-01T09:00:00Z'), '01/12 às 09:00');
  assert.equal(ui.formatarDataHora('2026-12-01T09:00:00+00:00', true), '01/12/2026 às 09:00');
  assert.equal(ui.formatarDataHora('invalida'), '—');

  amb.elemento('raiz').children.push(filho);
  assert.equal(ui.encontrarClasse(amb.elemento('raiz'), 'badge'), filho);
  assert.equal(ui.encontrarClasse(null, 'badge'), null);

  amb.elemento('barra').dataset.percent = '50';
  ui.observarProgresso(amb.elemento('barra'));
  assert.ok(amb.chamadas.observados.includes(amb.elemento('barra')));
});

test('todas as telas nao congeladas carregam o ajuste de layout do doador', () => {
  const pasta = new URL('../resources/views/usuario/', import.meta.url);
  const congeladas = new Set(['agendamentos.blade.php', 'local.blade.php']);

  readdirSync(pasta)
    .filter((nome) => nome.endsWith('.blade.php') && !congeladas.has(nome))
    .forEach((nome) => {
      const conteudo = readFileSync(new URL(nome, pasta), 'utf8');
      if (!conteudo.includes('js/usuario/components.js')) {
        return;
      }

      assert.match(conteudo, /js\/usuario\/layout-doador\.js/, nome);
    });
});
