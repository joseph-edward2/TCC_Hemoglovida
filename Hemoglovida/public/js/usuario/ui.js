/* ===================================================
   UI-DOADOR.JS
   Helpers de UI compartilhados pelas páginas do doador.
   Toda saída é feita com textContent/value; nunca innerHTML.
=================================================== */

(function () {
  function texto(id, valor) {
    const elemento = document.getElementById(id);
    if (elemento) {
      elemento.textContent = valor ?? '';
    }
  }

  function valor(id, conteudo) {
    const elemento = document.getElementById(id);
    if (elemento) {
      elemento.value = conteudo ?? '';
    }
  }

  function criar(tag, classe, conteudo) {
    const elemento = document.createElement(tag);
    if (classe) {
      elemento.className = classe;
    }
    if (conteudo !== undefined) {
      elemento.textContent = conteudo;
    }

    return elemento;
  }

  function encontrarClasse(elemento, classe) {
    if (!elemento) {
      return null;
    }
    if (elemento.classList?.contains?.(classe) || String(elemento.className || '').split(/\s+/).includes(classe)) {
      return elemento;
    }

    for (const filho of elemento.children ?? []) {
      const encontrado = encontrarClasse(filho, classe);
      if (encontrado) {
        return encontrado;
      }
    }

    return null;
  }

  function formatarData(valor) {
    if (!valor) {
      return '';
    }
    const partes = String(valor).slice(0, 10).split('-');
    if (partes.length !== 3) {
      return String(valor);
    }

    return `${partes[2]}/${partes[1]}/${partes[0]}`;
  }

  function formatarTelefone(valor) {
    const digitos = String(valor ?? '').replace(/\D/g, '').slice(0, 11);
    if (digitos.length === 0) {
      return '';
    }
    if (digitos.length <= 2) {
      return `(${digitos}`;
    }
    if (digitos.length <= 6) {
      return `(${digitos.slice(0, 2)}) ${digitos.slice(2)}`;
    }
    if (digitos.length <= 10) {
      return `(${digitos.slice(0, 2)}) ${digitos.slice(2, 6)}-${digitos.slice(6)}`;
    }

    return `(${digitos.slice(0, 2)}) ${digitos.slice(2, 7)}-${digitos.slice(7)}`;
  }

  function iniciais(nome) {
    const partes = String(nome || '').trim().split(/\s+/).filter(Boolean);
    if (partes.length === 0) return '?';
    return partes.slice(0, 2).map((p) => p[0].toUpperCase()).join('');
  }

  function primeiroNome(nome) {
    const partes = String(nome || '').trim().split(/\s+/).filter(Boolean);
    return partes[0] || 'doador';
  }

  function formatarDataCurta(valor, comAno = false) {
    if (!valor) {
      return '—';
    }
    const partes = String(valor).slice(0, 10).split('-');
    if (partes.length !== 3) {
      return '—';
    }

    return comAno ? `${partes[2]}/${partes[1]}/${partes[0]}` : `${partes[2]}/${partes[1]}`;
  }

  function formatarDataHora(valor, comAno = false) {
    if (!valor) {
      return '—';
    }
    const texto = String(valor);
    const partes = texto.slice(0, 10).split('-');
    const hora = texto.match(/[T ](\d{2}):(\d{2})/);
    if (partes.length !== 3 || hora === null) {
      return '—';
    }

    return `${formatarDataCurta(texto, comAno)} às ${hora[1]}:${hora[2]}`;
  }

  const observadorProgresso = typeof IntersectionObserver === 'undefined'
    ? null
    : new IntersectionObserver((entradas) => {
      entradas.forEach((entrada) => {
        if (entrada.isIntersecting) {
          entrada.target.style.width = `${entrada.target.dataset.percent || 0}%`;
          observadorProgresso.unobserve(entrada.target);
        }
      });
    }, { threshold: 0.3 });

  function observarProgresso(barra) {
    if (observadorProgresso && barra) {
      observadorProgresso.observe(barra);
    }
  }

  globalThis.UiDoador = Object.assign(globalThis.UiDoador || {}, {
    texto,
    valor,
    criar,
    encontrarClasse,
    formatarData,
    formatarDataCurta,
    formatarDataHora,
    formatarTelefone,
    iniciais,
    primeiroNome,
    observarProgresso,
  });
})();
