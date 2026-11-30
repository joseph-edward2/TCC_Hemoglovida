document.addEventListener('DOMContentLoaded', async () => {
  let temporizadorRenovacao = null;

  const { texto, criar } = globalThis.UiDoador;
    
  function limparRenovacao() {
    if (temporizadorRenovacao === null) {
      return;
    }
    window.clearTimeout(temporizadorRenovacao);
    temporizadorRenovacao = null;
  }

  function definirErroQr() {
    texto('id-qr', 'Não foi possível gerar o QR Code.');
    const botao = document.getElementById('qr-retry');
    if (botao) {
      botao.hidden = false;
    }
  }

  function limparErroQr() {
    const botao = document.getElementById('qr-retry');
    if (botao) {
      botao.hidden = true;
    }
  }

  function gerarQr(token) {
    const canvas = document.getElementById('qr-canvas');
    if (!canvas || typeof globalThis.qrcode !== 'function') {
      throw new Error('Biblioteca de QR indisponível.');
    }

    const qr = globalThis.qrcode(0, 'M');
    qr.addData(token);
    qr.make();
    const modulos = Number(qr.getModuleCount());
    if (!Number.isFinite(modulos) || modulos <= 0) {
      throw new Error('QR inválido.');
    }

    const silencio = 4;
    const escala = 4;
    const tamanho = (modulos + silencio * 2) * escala;
    const densidade = Math.max(1, Math.floor(window.devicePixelRatio || 1));
    canvas.width = tamanho * densidade;
    canvas.height = tamanho * densidade;
    canvas.style.width = `${tamanho}px`;
    canvas.style.height = `${tamanho}px`;

    const contexto = canvas.getContext('2d');
    if (!contexto) {
      throw new Error('Canvas indisponível.');
    }
    if (typeof contexto.setTransform === 'function') {
      contexto.setTransform(densidade, 0, 0, densidade, 0, 0);
    } else {
      contexto.scale(densidade, densidade);
    }

    contexto.fillStyle = '#ffffff';
    contexto.fillRect(0, 0, tamanho, tamanho);
    contexto.fillStyle = '#000000';

    for (let linha = 0; linha < modulos; linha += 1) {
      for (let coluna = 0; coluna < modulos; coluna += 1) {
        if (qr.isDark(linha, coluna)) {
          contexto.fillRect(
            Math.floor((coluna + silencio) * escala),
            Math.floor((linha + silencio) * escala),
            Math.floor(escala),
            Math.floor(escala),
          );
        }
      }
    }
  }

  async function carregarResumo() {
    const resposta = await globalThis.ApiDoador.enviar('caderneta/resumo');
    if (resposta === null) {
      return;
    }

    const resumo = resposta.data || {};
    globalThis.LayoutDoador.registrarDoador(resumo);
    texto('id-nome', resumo.nome_doador);
    texto('id-tipo', resumo.tipo_sanguineo);
    texto('id-genero', resumo.sexo_doador);
    texto('id-nascimento', globalThis.UiDoador.formatarDataCurta(resumo.data_nasc_doador, true));
    texto('id-doacoes', resumo.total_doacoes ?? 0);
    texto('id-dias', resumo.dias_desde_ultima ?? '—');

    globalThis.LayoutDoador.definirAvatar(
      document.getElementById('id-avatar'),
      resumo.nome_doador,
      resumo.tem_foto,
    );
  }

  async function carregarHistorico() {
    const resposta = await globalThis.ApiDoador.enviar('caderneta?apenas_doacoes=true');
    if (resposta === null) {
      return;
    }

    const lista = document.getElementById('caderneta-lista');
    if (!lista) {
      return;
    }

    const doacoes = Array.isArray(resposta.data) ? resposta.data : [];
    lista.replaceChildren(...doacoes.map((doacao) => {
      const item = criar('li', 'caderneta-history__item', doacao.hemocentro.nome || 'Hemocentro');
      item.appendChild(criar('span', 'caderneta-history__date', globalThis.UiDoador.formatarDataHora(doacao.data_hora_coleta)));

      return item;
    }));
  }

  async function carregarQr() {
    limparRenovacao();

    try {
      const resposta = await globalThis.ApiDoador.enviar('qr');
      if (resposta === null) {
        definirErroQr();

        return;
      }

      const dados = resposta.data || {};
      if (!dados.token) {
        definirErroQr();

        return;
      }

      gerarQr(dados.token);
      limparErroQr();
      texto('id-qr', `Válido por ${Math.round((dados.validade_segundos || 300) / 60)} min`);

      const milissegundos = Math.max(0, (dados.validade_segundos || 300) - 30) * 1000;
      temporizadorRenovacao = window.setTimeout(() => {
        if (!document.hidden) {
          carregarQr();
        }
      }, milissegundos);
    } catch (erro) {
      definirErroQr();
      console.error('Não foi possível gerar o QR Code da carteirinha.');
    }
  }

  document.getElementById('btn-pdf').addEventListener('click', () => {
    window.print();
  });
  document.getElementById('btn-share').addEventListener('click', () => {
    if (navigator.share) {
      navigator.share({ title: 'Carteirinha de Doador — Hemoglovida', url: window.location.href });

      return;
    }
    if (navigator.clipboard) {
      navigator.clipboard.writeText(window.location.href);
    }
  });
  document.getElementById('qr-retry').addEventListener('click', () => carregarQr());
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
      carregarQr();
    }
  });
  window.addEventListener?.('pagehide', limparRenovacao);

  await carregarResumo();
  await carregarHistorico();
  await carregarQr();
});

