document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('recuperar-senha-form');
  const emailInput = document.getElementById('email');
  const submitButton = document.getElementById('submit-button');
  const resendSection = document.getElementById('resend-section');
  const resendButton = document.getElementById('resend-button');
  const countdownEl = document.getElementById('resend-countdown');
  const TEMPO_ESPERA = 60;
  let segundosRestantes = TEMPO_ESPERA;
  let intervaloId = null;

  function validarEmailFormulario() {
    const resultado = validarEmail(emailInput.value);
    if (resultado.valido) {
      globalThis.limparErro(emailInput);

      return true;
    }

    globalThis.mostrarErro(emailInput, resultado.mensagem);

    return false;
  }

  function iniciarContagem() {
    segundosRestantes = TEMPO_ESPERA;
    countdownEl.textContent = segundosRestantes;
    resendButton.disabled = true;
    clearInterval(intervaloId);
    intervaloId = setInterval(() => {
      segundosRestantes--;
      countdownEl.textContent = segundosRestantes;
      if (segundosRestantes <= 0) {
        clearInterval(intervaloId);
        resendButton.disabled = false;
      }
    }, 1000);
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!validarEmailFormulario()) {
      emailInput.focus();

      return;
    }

    const resposta = await globalThis.ApiDoador.enviar('senha/esqueci', {
      metodo: 'POST',
      botao: submitButton,
      mapaCampos: { email_doador: 'email' },
      dados: { email_doador: emailInput.value },
    });

    if (resposta !== null) {
      submitButton.disabled = true;
      resendSection.hidden = false;
      iniciarContagem();
    }
  });

  resendButton.addEventListener('click', async () => {
    const resposta = await globalThis.ApiDoador.enviar('senha/esqueci', {
      metodo: 'POST',
      botao: resendButton,
      mapaCampos: { email_doador: 'email' },
      dados: { email_doador: emailInput.value },
    });

    if (resposta !== null) {
      iniciarContagem();
    }
  });
});
