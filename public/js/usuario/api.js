(function (global) {
  const BASE_URL = '/api/v1/doador';

  class ApiError extends Error {
    constructor(status, mensagem, corpo) {
      super(mensagem || 'Não foi possível concluir a solicitação.');
      this.name = 'ApiError';
      this.status = status;
      this.corpo = corpo || {};
      this.errors = this.corpo.errors || {};
    }
  }

  function obterTokenCsrf() {
    const tokenDaPagina = global.document
      ?.querySelector?.('meta[name="csrf-token"]')
      ?.getAttribute('content');

    if (tokenDaPagina) {
      return { nome: 'X-CSRF-TOKEN', valor: tokenDaPagina };
    }

    const partes = String(global.document?.cookie || '').split(';');

    for (const parte of partes) {
      const indice = parte.indexOf('=');
      if (indice === -1) {
        continue;
      }

      if (parte.slice(0, indice).trim() === 'XSRF-TOKEN') {
        return {
          nome: 'X-XSRF-TOKEN',
          valor: decodeURIComponent(parte.slice(indice + 1).trim()),
        };
      }
    }

    return null;
  }

  async function request(caminho, opcoes = {}) {
    const metodo = String(opcoes.metodo || 'GET').toUpperCase();
    const dados = opcoes.dados;
    const headers = { Accept: 'application/json' };
    let corpo;

    if (dados !== undefined && dados !== null) {
      if (typeof FormData !== 'undefined' && dados instanceof FormData) {
        corpo = dados;
      } else {
        headers['Content-Type'] = 'application/json';
        corpo = JSON.stringify(dados);
      }
    }

    const tokenCsrf = obterTokenCsrf();
    if (tokenCsrf) {
      headers[tokenCsrf.nome] = tokenCsrf.valor;
    }

    const url = `${BASE_URL}/${String(caminho).replace(/^\/+/, '')}`;
    const resposta = await global.fetch(url, {
      method: metodo,
      credentials: 'same-origin',
      headers,
      body: corpo,
    });

    let corpoResposta = {};
    try {
      corpoResposta = await resposta.json();
    } catch (erro) {
      corpoResposta = {};
    }

    if (!resposta.ok) {
      throw new ApiError(resposta.status, corpoResposta.message, corpoResposta);
    }

    return corpoResposta;
  }

  function escreverErroGeral(mensagem) {
    const elemento = global.document?.getElementById('erro-form');
    if (!elemento) {
      return;
    }

    elemento.textContent = mensagem;
    elemento.hidden = false;
  }

  function limparErros(mapaCampos = {}) {
    Object.values(mapaCampos).forEach((id) => {
      global.limparErro?.(global.document?.getElementById(id));
    });

    const elemento = global.document?.getElementById('erro-form');
    if (elemento) {
      elemento.textContent = '';
      elemento.hidden = true;
    }
  }

  function extrairErros(erro, mapaCampos = {}) {
    const resultado = {};
    const erros = erro instanceof ApiError ? erro.errors : {};

    Object.entries(erros).forEach(([campo, mensagens]) => {
      const mensagem = Array.isArray(mensagens) ? mensagens[0] : String(mensagens);
      const destino = mapaCampos[campo] || 'erro-form';
      resultado[destino] = mensagem;
    });

    return resultado;
  }

  function tratarErro(erro, mapaCampos = {}) {
    if (erro instanceof ApiError && erro.status === 401) {
      escreverErroGeral('Faça login para continuar.');
      global.window?.location?.assign?.('login.html');
      return;
    }

    if (erro instanceof ApiError && erro.status === 419) {
      escreverErroGeral('Sua sessão expirou. A página será recarregada.');
      global.window?.location?.reload?.();
      return;
    }

    if (erro instanceof ApiError && erro.status === 429) {
      escreverErroGeral(erro.message);
      return;
    }

    if (erro instanceof ApiError && erro.status === 422) {
      Object.entries(extrairErros(erro, mapaCampos)).forEach(([id, mensagem]) => {
        if (id === 'erro-form') {
          escreverErroGeral(mensagem);
          return;
        }

        global.mostrarErro?.(global.document?.getElementById(id), mensagem);
      });
      return;
    }

    escreverErroGeral(erro instanceof ApiError && erro.message ? erro.message : 'Não foi possível concluir a solicitação. Tente novamente.');
  }

  async function enviar(caminho, opcoes = {}) {
    const botao = opcoes.botao;
    limparErros(opcoes.mapaCampos);

    if (botao) {
      botao.disabled = true;
    }

    try {
      return await request(caminho, opcoes);
    } catch (erro) {
      tratarErro(erro, opcoes.mapaCampos);

      return null;
    } finally {
      if (botao) {
        botao.disabled = false;
      }
    }
  }

  global.ApiDoador = { ApiError, enviar, extrairErros, limparErros, request, tratarErro };
})(typeof window !== 'undefined' ? window : globalThis);
