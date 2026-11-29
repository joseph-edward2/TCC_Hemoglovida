document.addEventListener('DOMContentLoaded', async () => {
  const { texto, criar, encontrarClasse, observarProgresso: observarBarra, formatarDataCurta, formatarDataHora } = globalThis.UiDoador;

  function cartaoCampanha(campanha) {
    const artigo = criar('article', 'campaign-card');
    const imagem = criar('div', 'campaign-card__image-wrapper');
    if (campanha.urgencia === 'critico') {
      imagem.appendChild(criar('span', 'campaign-card__badge', 'Crítico'));
    }
    artigo.appendChild(imagem);

    const corpo = criar('div', 'campaign-card__body');
    corpo.appendChild(criar('h3', 'campaign-card__title', campanha.titulo || campanha.local || 'Campanha de doação'));

    const meta = criar('div', 'campaign-card__meta');
    meta.appendChild(criar('span', '', campanha.hemocentro || 'Hemocentro'));
    meta.appendChild(criar('span', '', formatarDataHora(campanha.data_hora)));
    corpo.appendChild(meta);

    const progresso = criar('div', 'campaign-card__progress');
    const rotulos = criar('div', 'campaign-card__progress-labels');
    rotulos.appendChild(criar('span', '', 'Meta atingida'));
    rotulos.appendChild(criar('span', '', `${campanha.progresso ?? campanha.percentual ?? 0}%`));
    progresso.appendChild(rotulos);
    const barra = criar('div', 'campaign-card__progress-bar');
    const preenchimento = criar('div', 'campaign-card__progress-fill');
    preenchimento.dataset.percent = String(campanha.progresso ?? campanha.percentual ?? 0);
    barra.appendChild(preenchimento);
    progresso.appendChild(barra);
    corpo.appendChild(progresso);

    const ajudar = criar('button', 'btn btn-primary', 'Quero Ajudar');
    ajudar.type = 'button';
    ajudar.addEventListener('click', () => { window.location.href = 'pedidos.html'; });
    corpo.appendChild(ajudar);
    artigo.appendChild(corpo);

    return artigo;
  }

  function itemVisitado(item) {
    const linha = criar('div', 'visited-item');
    const esquerda = criar('div', 'visited-item__left');
    esquerda.appendChild(criar('span', 'visited-item__icon'));
    const detalhes = criar('div');
    detalhes.appendChild(criar('p', 'visited-item__name', item.nome || 'Hemocentro'));
    detalhes.appendChild(criar('p', 'visited-item__date', `Última visita: ${formatarDataCurta(item.ultima_visita_em)}`));
    esquerda.appendChild(detalhes);
    linha.appendChild(esquerda);

    const agendar = criar('button', 'btn btn-primary', 'Agendar novamente');
    agendar.type = 'button';
    agendar.addEventListener('click', () => { window.location.href = 'agendamentos.html'; });
    linha.appendChild(agendar);

    return linha;
  }

  function itemAlerta(item) {
    const linha = criar('div', 'alert-item');
    linha.appendChild(criar('p', 'alert-item__title', item.titulo || 'Alerta'));
    linha.appendChild(criar('p', 'alert-item__text', item.mensagem || ''));
    const link = criar('a', 'alert-item__link', 'Realizar agendamento');
    link.href = 'agendamentos.html';
    linha.appendChild(link);
    return linha;
  }

  const resposta = await globalThis.ApiDoador.enviar('dashboard');
  if (resposta === null) return;

  const dados = resposta.data || {};
  const doador = dados.doador || {};
  const doacoes = dados.doacoes || {};
  const agendamento = dados.proximo_agendamento;

  globalThis.LayoutDoador?.aplicarPerfil?.(doador);
  texto('dash-nome', globalThis.UiDoador.primeiroNome(doador.nome_doador || 'doador'));
  if (doacoes.pode_doar) {
    texto('dash-alerta', doacoes.dias_desde_ultima === null || doacoes.dias_desde_ultima === undefined
       ? 'Você já pode doar novamente. Sua generosidade faz diferença!'
      : `Você já pode doar novamente. Fazem ${doacoes.dias_desde_ultima} dias desde sua última doação.`);
  } else {
    texto('dash-alerta', `Próxima data elegível: ${formatarDataCurta(doacoes.proxima_data_elegivel)}.`);
  }
  texto('dash-tipo', doador.tipo_sanguineo || '—');
  texto('dash-total', doacoes.total ?? 0);
  texto('dash-vidas', doacoes.vidas_impactadas ?? 0);
  texto('dash-hemocentros', doacoes.hemocentros_visitados ?? 0);
  texto('dash-proxima', agendamento ? formatarDataHora(agendamento.data_hora_agendamento) : formatarDataCurta(doacoes.proxima_data_elegivel));
  texto('nao-lidas', dados.notificacoes_nao_lidas ?? 0);

  const campanhas = document.getElementById('campanhas-lista');
  if (campanhas) {
    const cartoes = (dados.campanhas_proximas || []).map(cartaoCampanha);
    campanhas.replaceChildren(...cartoes);
    cartoes.forEach((cartao) => observarBarra(encontrarClasse(cartao, 'campaign-card__progress-fill')));
  }

  const visitados = document.getElementById('visitados-lista');
  if (visitados) visitados.replaceChildren(...(dados.hemocentros_visitados || []).map(itemVisitado));

  const alertas = document.getElementById('alertas-lista');
  if (alertas) alertas.replaceChildren(...(dados.alertas_criticos || []).map(itemAlerta));

  texto('agendamento-protocolo', agendamento?.protocolo ? `Protocolo: ${agendamento.protocolo}` : '');
  texto('agendamento-hemocentro', agendamento ? (agendamento.hemocentro_nome || agendamento.hemocentro || 'Hemocentro') : '');
  texto('agendamento-data', agendamento ? formatarDataHora(agendamento.data_hora_agendamento) : '');
  texto('agendamento-status', agendamento ? (agendamento.status || 'agendado') : '');
  const agendamentoCard = document.getElementById('agendamento-card');
  if (agendamentoCard) agendamentoCard.hidden = !agendamento;

  const irParaAgendamentos = () => { window.location.href = 'agendamentos.html'; };
  ['agendar-btn', 'novo-agendamento-btn', 'agendamento-cancelar', 'agendamento-reagendar'].forEach((id) => {
    document.getElementById(id).addEventListener('click', irParaAgendamentos);
  });
  document.getElementById('ver-notificacoes').addEventListener('click', () => {
    window.location.href = 'pedidos.html';
  });
});