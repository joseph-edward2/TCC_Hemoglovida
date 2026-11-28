/* ===================================================
   LAYOUT-DOADOR.JS
   Aplica perfil do doador em elementos declarativos
   [data-nome-doador] e [data-avatar-doador].
=================================================== */

(function () {
  let perfil = null;
  let carregando = null;
  let observador = null;

  function primeiroNome(nome) {
    if (globalThis.UiDoador?.primeiroNome) return globalThis.UiDoador.primeiroNome(nome);
    const partes = String(nome || '').trim().split(/\s+/).filter(Boolean);
    return partes[0] || 'doador';
  }

  function iniciais(nome) {
    if (globalThis.UiDoador?.iniciais) return globalThis.UiDoador.iniciais(nome);
    const partes = String(nome || '').trim().split(/\s+/).filter(Boolean);
    return partes.slice(0, 2).map((p) => p[0].toUpperCase()).join('') || '';
  }

  function aplicarNome(el, nome) {
    const modo = el.dataset.nomeDoador || 'primeiro';
    el.textContent = modo === 'completo' ? nome : primeiroNome(nome);
  }

  function aplicarAvatar(img, nome, temFoto) {
    const fallback = img.parentElement?.querySelector('[data-avatar-fallback-icon]');
    if (temFoto) {
      img.src = `/api/v1/doador/perfil/foto?t=${encodeURIComponent(String(perfil?.updated_at || Date.now()))}`;
      img.alt = nome || 'Foto do doador';
      img.hidden = false;
      if (fallback) fallback.hidden = true;
      return;
    }

    img.removeAttribute('src');
    img.hidden = true;
    if (fallback) {
      fallback.hidden = false;
    } else {
      img.alt = iniciais(nome);
    }
  }

  function aplicar(dados) {
    perfil = dados;
    const nome = String(dados.nome_doador || '').trim();
    if (!nome) return;

    document.querySelectorAll('[data-nome-doador]').forEach((el) => aplicarNome(el, nome));
    document.querySelectorAll('[data-avatar-doador]').forEach((img) => aplicarAvatar(img, nome, Boolean(dados.tem_foto)));

    const nomeNav = document.querySelector('.user span:not([data-nome-doador])') || document.querySelector('.user span');
    if (nomeNav) nomeNav.textContent = `Ol, ${primeiroNome(nome)}`;
    const imgNav = document.querySelector('.user img.avatar:not([data-avatar-doador])') || document.querySelector('.user img.avatar');
    if (imgNav) definirAvatar(imgNav, nome, Boolean(dados.tem_foto));
  }

  async function carregarPerfil() {
    if (perfil) { aplicar(perfil); return perfil; }
    if (carregando) return carregando;

    carregando = (async () => {
      try {
        const requisicao = globalThis.ApiDoador.requisicao || ((caminho, opcoes = {}) => globalThis.ApiDoador.enviar(String(caminho).replace(/^\//, ''), opcoes));
        const resposta = await requisicao('/perfil', { method: 'GET' });
        perfil = resposta.data || null;
        if (perfil) aplicar(perfil);
        return perfil;
      } catch (erro) {
        if (erro.status !== 401) console.warn('Falha ao carregar perfil do doador.', erro);
        return null;
      } finally {
        carregando = null;
      }
    })();

    return carregando;
  }

  function aguardarElementos() {
    if (document.querySelector('[data-nome-doador], [data-avatar-doador], .user img.avatar, .user span')) {
      carregarPerfil();
      return;
    }
    if (observador || typeof MutationObserver === 'undefined') return;
    observador = new MutationObserver(() => {
      if (document.querySelector('[data-nome-doador], [data-avatar-doador], .user img.avatar, .user span')) {
        observador.disconnect();
        observador = null;
        carregarPerfil();
      }
    });
    observador.observe(document.documentElement, { childList: true, subtree: true });
    setTimeout(() => { observador.disconnect(); observador = null; }, 3000);
  }

  function registrarLogout() {
    document.addEventListener('click', async (evento) => {
      const botao = evento.target.closest('#logout-link');
      if (!botao) return;
      evento.preventDefault();
      try { await ApiDoador.requisicao('/logout', { method: 'POST' }); }
      finally { window.location.href = '/usuario/login.html'; }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    aguardarElementos();
    registrarLogout();
  });
  document.addEventListener('componentes:carregados', carregarPerfil);

  function urlFotoComCache() {
    return `/api/v1/doador/perfil/foto?t=${Date.now()}`;
  }

  function definirAvatar(img, nome, temFoto) {
    if (!img) return;
    if (temFoto) {
      img.src = urlFotoComCache();
      img.alt = nome || 'Foto do doador';
      img.hidden = false;
      img.onerror = () => {
        img.onerror = null;
        img.removeAttribute('src');
        img.src = 'data:image/svg+xml;utf8,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#e7edf4"/><text x="32" y="36" font-size="22" text-anchor="middle" fill="#4b5563" font-family="Arial">${iniciais(nome)}</text></svg>`);
        img.hidden = false;
      };
      return;
    }
    img.onerror = null;
    img.src = 'data:image/svg+xml;utf8,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#e7edf4"/><text x="32" y="36" font-size="22" text-anchor="middle" fill="#4b5563" font-family="Arial">${iniciais(nome)}</text></svg>`);
    img.alt = nome || 'Foto do doador';
    img.hidden = false;
  }

  function aplicarLogo() {
    const logos = document.querySelectorAll('.logo img');
    if (logos.forEach) logos.forEach((img) => { img.src = '/assets/logo.png'; });
    const logo = document.querySelector('.logo img');
    if (logo && !logos.length) logo.src = '/assets/logo.png';
  }

  function registrarDoador(dados) {
    if (!dados) return;
    perfil = { ...(perfil || {}), ...dados };
    aplicar(perfil);
  }

  async function carregarPerfilCompat({ forcar = false } = {}) {
    if (forcar) perfil = null;
    aplicarLogo();
    return carregarPerfil();
  }

  document.addEventListener('DOMContentLoaded', aplicarLogo);
  document.addEventListener('componentes:carregados', aplicarLogo);

  globalThis.LayoutDoador = {
    atualizar: () => { perfil = null; return carregarPerfil(); },
    aplicarPerfil: aplicar,
    carregarPerfil: carregarPerfilCompat,
    registrarDoador,
    definirAvatar,
    urlFotoComCache,
  };
})();
