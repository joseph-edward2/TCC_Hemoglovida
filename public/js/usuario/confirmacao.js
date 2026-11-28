document.addEventListener('DOMContentLoaded', () => {
  const inputs = Array.from(document.querySelectorAll('.code-input'));
  const erro = document.getElementById('erro-codigo');
  const form = document.getElementById('confirmacao-form');
  const botaoConfirmar = form.querySelector('button[type="submit"]');
  const botaoReenviar = document.getElementById('resend-code');
  const mapaCampos = { codigo: 'codigo-1' };

  function limparErroCodigo() {
    inputs.forEach((input) => {
      input.classList.remove('form-input--invalid');
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
    });
    erro.textContent = '';
    erro.hidden = true;
  }

  function mostrarErroCodigo(mensagem = 'Preencha todos os 6 dígitos do código.') {
    inputs.forEach((input) => {
      if (input.value === '') {
        input.classList.add('form-input--invalid');
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', 'erro-codigo');
      } else {
        input.classList.remove('form-input--invalid');
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
      }
    });
    erro.textContent = mensagem;
    erro.hidden = false;
  }

  function codigoCompleto() {
    return inputs.length === 6 && inputs.every((input) => /^\d$/.test(input.value));
  }

  function codigo() {
    return inputs.map((input) => input.value).join('');
  }

  if (inputs[0]) {
    inputs[0].focus();
  }

  inputs.forEach((input, index) => {
    input.addEventListener('input', () => {
      input.value = input.value.replace(/\D/g, '').slice(0, 1);

      if (codigoCompleto()) {
        limparErroCodigo();
      } else if (!erro.hidden) {
        mostrarErroCodigo();
      }

      if (input.value && index < inputs.length - 1) {
        inputs[index + 1].focus();
      }
    });

    input.addEventListener('keydown', (event) => {
      if (event.key === 'Backspace' && !input.value && index > 0) {
        inputs[index - 1].focus();
      }
    });

    input.addEventListener('paste', (event) => {
      const colado = (event.clipboardData || window.clipboardData)
        .getData('text')
        .replace(/\D/g, '')
        .slice(0, inputs.length);

      if (!colado) {
        return;
      }

      event.preventDefault();
      colado.split('').forEach((digito, posicao) => {
        if (inputs[posicao]) {
          inputs[posicao].value = digito;
        }
      });

      if (codigoCompleto()) {
        limparErroCodigo();
      }

      const proximoVazio = inputs.findIndex((item) => !item.value);
      inputs[proximoVazio === -1 ? inputs.length - 1 : proximoVazio].focus();
    });
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!codigoCompleto()) {
      mostrarErroCodigo();
      const primeiroVazio = inputs.find((input) => !/^\d$/.test(input.value));
      if (primeiroVazio) {
        primeiroVazio.focus();
      }

      return;
    }

    limparErroCodigo();
    const resposta = await globalThis.ApiDoador.enviar('login/codigo', {
      metodo: 'POST',
      botao: botaoConfirmar,
      mapaCampos,
      dados: { codigo: codigo() },
    });

    if (resposta !== null) {
      window.location.href = 'dashboard.html';
    }
  });

  botaoReenviar.addEventListener('click', async () => {
    const resposta = await globalThis.ApiDoador.enviar('login/codigo/reenviar', {
      metodo: 'POST',
      botao: botaoReenviar,
      mapaCampos,
    });

    if (resposta !== null) {
      const status = document.getElementById('confirmacao-status');
      if (status) {
        status.textContent = `Código reenviado para ${resposta.data?.destino ?? 'seu e-mail'}.`;
        status.hidden = false;
      }
    }
  });

  document.getElementById('voltar-link').addEventListener('click', (event) => {
    event.preventDefault();
    history.back();
  });
});
