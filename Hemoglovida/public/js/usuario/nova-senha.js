document.addEventListener('DOMContentLoaded', () => {
  const senha = document.getElementById('nova-senha');
  const confirmar = document.getElementById('confirmar-nova-senha');
  const form = document.getElementById('nova-senha-form');
  const botao = form.querySelector('button[type="submit"]');
  const parametros = new URLSearchParams(window.location.search);
  const requirements = {
    length: document.querySelector('[data-requirement="length"]'),
    uppercase: document.querySelector('[data-requirement="uppercase"]'),
    lowercase: document.querySelector('[data-requirement="lowercase"]'),
    number: document.querySelector('[data-requirement="number"]'),
    special: document.querySelector('[data-requirement="special"]'),
    match: document.querySelector('[data-requirement="match"]'),
  };

  function atualizarRequisito(item, valido) {
    if (!item) {
      return;
    }

    item.classList.toggle('requirement-item--valid', valido);
    item.classList.toggle('requirement-item--invalid', !valido);
  }

  function atualizarRequisitos() {
    const valor = senha.value;
    atualizarRequisito(requirements.length, valor.length >= 8);
    atualizarRequisito(requirements.uppercase, /[A-Z]/.test(valor));
    atualizarRequisito(requirements.lowercase, /[a-z]/.test(valor));
    atualizarRequisito(requirements.number, /[0-9]/.test(valor));
    atualizarRequisito(requirements.special, /[^\p{L}\p{N}]/u.test(valor));
    atualizarRequisito(requirements.match, valor.length > 0 && valor === confirmar.value);
  }

  senha.addEventListener('input', atualizarRequisitos);
  confirmar.addEventListener('input', atualizarRequisitos);

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    atualizarRequisitos();

    const senhaValida = validarSenha(senha.value);
    const confirmacaoValida = validarConfirmacaoSenha(confirmar.value, senha.value);
    if (!senhaValida.valido) {
      globalThis.mostrarErro(senha, senhaValida.mensagem);
    } else {
      globalThis.limparErro(senha);
    }
    if (!confirmacaoValida.valido) {
      globalThis.mostrarErro(confirmar, confirmacaoValida.mensagem);
    } else {
      globalThis.limparErro(confirmar);
    }
    if (!senhaValida.valido || !confirmacaoValida.valido) {
      return;
    }

    const resposta = await globalThis.ApiDoador.enviar('senha/redefinir', {
      metodo: 'POST',
      botao,
      mapaCampos: {
        email_doador: 'erro-form',
        token: 'erro-form',
        senha_doador: 'nova-senha',
        senha_doador_confirmation: 'confirmar-nova-senha',
      },
      dados: {
        email_doador: parametros.get('email') || '',
        token: parametros.get('token') || '',
        senha_doador: senha.value,
        senha_doador_confirmation: confirmar.value,
      },
    });

    if (resposta !== null) {
      window.location.href = 'login.html';
    }
  });
});
