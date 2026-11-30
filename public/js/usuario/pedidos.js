document.addEventListener('DOMContentLoaded', async () => {
  globalThis.LayoutDoador?.carregarPerfil?.();

  const grid = document.getElementById('pedidos-grid');
  const totalEl = document.getElementById('pedidos-total');
  const criticosEl = document.getElementById('pedidos-criticos');
  const vazioEl = document.getElementById('pedidos-vazio');
  const loadMore = document.getElementById('load-more');
  const localizacao = document.getElementById('localizacao');
  const bloodFilter = document.getElementById('bloodFilter');
  const distanceFilter = document.getElementById('distanceFilter');
  const porPagina = 10;
  let pagina = 1;

  const { criar, encontrarClasse, observarProgresso: observarBarra } = globalThis.UiDoador;

  function compartilhar() {
    const url = window.location.href;
    if (navigator.share) {
      navigator.share({ title: 'Pedidos de Doação — Hemoglovida', url });

      return;
    }
    if (navigator.clipboard) {
      navigator.clipboard.writeText(url);
    }
  }

  function rotuloUrgencia(urgencia) {
    const rotulos = { critico: 'Crítico', urgente: 'Urgente', rotina: 'Rotina' };

    return rotulos[urgencia] || 'Rotina';
  }

  function percentual(dados) {
    const meta = Number(dados.meta_doadores);
    const atuais = Number(dados.doadores_atuais);
    if (!Number.isFinite(meta) || meta <= 0 || !Number.isFinite(atuais)) {
      return 0;
    }

    return Math.max(0, Math.min(100, Math.round((atuais / meta) * 100)));
  }

  function cartao(notificacao) {
    const dados = notificacao.dados || {};
    const critico = dados.urgencia === 'critico';
    const artigo = criar('article', 'pedido-card');

    if (critico) {
      artigo.appendChild(criar('span', 'pedido-card__critical-badge', 'Crítico'));
    }

    const topo = criar('div', 'pedido-card__top');
    const icone = criar('span', dados.tipo_sanguineo ? 'pedido-card__icon' : 'pedido-card__icon pedido-card__icon--neutral');
    if (dados.tipo_sanguineo) {
      icone.textContent = dados.tipo_sanguineo;
    } else {
      icone.appendChild(criar('i', 'ph ph-users'));
    }
    topo.appendChild(icone);

    const info = criar('div', 'pedido-card__info');
    info.appendChild(criar('h3', 'pedido-card__title', notificacao.titulo || dados.instituicao || 'Pedido de doação'));
    info.appendChild(criar('p', 'pedido-card__subtitle', dados.motivo || notificacao.mensagem || ''));

    const tags = criar('div', 'pedido-card__tags');
    if (dados.instituicao) {
      tags.appendChild(criar('span', 'pedido-card__tag', dados.instituicao));
    }
    tags.appendChild(criar('span', 'pedido-card__tag', rotuloUrgencia(dados.urgencia)));
    if (dados.tipo_sanguineo) {
      tags.appendChild(criar('span', 'pedido-card__tag', dados.tipo_sanguineo));
    }
    if (dados.cidade) {
      tags.appendChild(criar('span', 'pedido-card__tag', `${dados.cidade}${dados.uf ? ` - ${dados.uf}` : ''}`));
    }
    info.appendChild(tags);
    topo.appendChild(info);
    artigo.appendChild(topo);

    const progresso = criar('div', 'pedido-card__progress');
    const rotulos = criar('div', 'pedido-card__progress-labels');
    rotulos.appendChild(criar('span', '', 'Meta de Doadores'));
    const fracao = criar('span', 'pedido-card__progress-fraction');
    fracao.appendChild(criar('strong', '', String(dados.doadores_atuais ?? 0)));
    fracao.appendChild(criar('span', 'total', `/${dados.meta_doadores ?? 0}`));
    rotulos.appendChild(fracao);
    progresso.appendChild(rotulos);

    const barra = criar('div', 'pedido-card__progress-bar');
    const preenchimento = criar('div', 'pedido-card__progress-fill');
    preenchimento.dataset.percent = String(percentual(dados));
    barra.appendChild(preenchimento);
    progresso.appendChild(barra);
    artigo.appendChild(progresso);

    const acoes = criar('div', 'pedido-card__actions');
    const ajudar = criar('button', 'btn btn-primary');
    ajudar.type = 'button';
    ajudar.appendChild(criar('i', 'ph-fill ph-heart'));
    ajudar.appendChild(criar('span', '', ' Quero ajudar'));
    ajudar.addEventListener('click', () => {
      window.location.href = dados.evento_id
        ? 'agendamentos.html?id_evento=' + encodeURIComponent(dados.evento_id)
        : 'agendamentos.html';
    });
    const share = criar('button', 'pedido-card__share');
    share.type = 'button';
    share.setAttribute('aria-label', 'Compartilhar');
    share.appendChild(criar('i', 'ph ph-share-network'));
    share.addEventListener('click', compartilhar);
    acoes.appendChild(ajudar);
    acoes.appendChild(share);
    artigo.appendChild(acoes);

    return artigo;
  }

  function parametros() {
    const consulta = new URLSearchParams({
      tipo: 'pedido_doacao',
      per_page: String(porPagina),
    });
    if (localizacao?.value) {
      consulta.set('cidade', localizacao.value);
    }
    if (bloodFilter?.value) {
      consulta.set('tipo_sanguineo', bloodFilter.value);
    }
    if (distanceFilter?.value) {
      consulta.set('raio_km', distanceFilter.value);
    }
    if (pagina > 1) {
      consulta.set('page', String(pagina));
    }

    return consulta.toString();
  }

  async function carregar(novaPagina = false) {
    const caminho = `notificacoes?${parametros()}`;
    const resposta = await globalThis.ApiDoador.enviar(caminho, { botao: novaPagina ? loadMore : undefined });
    if (resposta === null) {
      return;
    }

    const itens = Array.isArray(resposta.data) ? resposta.data : [];
    const meta = resposta.meta || {};
    const resumo = resposta.meta_resumo || meta;
    if (totalEl) {
      totalEl.textContent = String(resumo.total ?? itens.length);
    }
    if (criticosEl) {
      criticosEl.textContent = String(resumo.criticos ?? itens.filter((item) => item.dados?.urgencia === 'critico').length);
    }
    if (vazioEl) {
      vazioEl.hidden = itens.length > 0;
    }

    const cartoes = itens.map(cartao);
    if (novaPagina && grid) {
      cartoes.forEach((cartaoItem) => grid.appendChild(cartaoItem));
    } else if (grid) {
      grid.replaceChildren(...cartoes);
    }

    cartoes.forEach((cartaoItem) => {
      observarBarra(encontrarClasse(cartaoItem, 'pedido-card__progress-fill'));
    });

    if (loadMore) {
      const atual = Number(meta.current_page ?? pagina);
      const ultima = Number(meta.last_page ?? atual);
      loadMore.hidden = !(atual < ultima);
    }
  }

  [localizacao, bloodFilter, distanceFilter].forEach((filtro) => {
    filtro?.addEventListener('change', () => {
      pagina = 1;
      carregar();
    });
  });

  loadMore?.addEventListener('click', () => {
    pagina++;
    carregar(true);
  });

  await carregar();
});
