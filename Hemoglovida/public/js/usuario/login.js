document.addEventListener('DOMContentLoaded', () => {
  const cpfOuTelefone = document.getElementById('cpf-telefone');
  const senhaInput = document.getElementById('senha');
  const form = document.getElementById('login-form');
  const botao = form.querySelector('button[type="submit"]');
  const tocados = new Set();

  const cadastroSucesso = document.getElementById('cadastro-sucesso');
  if (cadastroSucesso && window.location.search.includes('cadastro=ok')) {
    cadastroSucesso.hidden = false;
    window.history?.replaceState?.({}, '', 'login.html');
  }

  if (cpfOuTelefone) {
    cpfOuTelefone.addEventListener('input', () => {
      cpfOuTelefone.value = maskCPF(cpfOuTelefone.value);
      if (tocados.has('cpf-telefone')) {
        validarIdentificador();
      }
    });
    cpfOuTelefone.addEventListener('blur', () => {
      tocados.add('cpf-telefone');
      validarIdentificador();
    });
  }

  senhaInput.addEventListener('input', () => {
    if (tocados.has('senha')) {
      validarSenhaLogin();
    }
  });
  senhaInput.addEventListener('blur', () => {
    tocados.add('senha');
    validarSenhaLogin();
  });

  function validarIdentificador() {
    const valor = cpfOuTelefone.value;
    const cpf = validarCpf(valor);
    const telefone = validarTelefone(valor);
    if (cpf.valido || telefone.valido) {
      globalThis.limparErro(cpfOuTelefone);

      return true;
    }

    globalThis.mostrarErro(cpfOuTelefone, 'Informe um CPF ou telefone válido.');

    return false;
  }

  function validarSenhaLogin() {
    if (senhaInput.value.length > 0) {
      globalThis.limparErro(senhaInput);

      return true;
    }

    globalThis.mostrarErro(senhaInput, 'Informe sua senha.');

    return false;
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const identificadorValido = validarIdentificador();
    const senhaValida = validarSenhaLogin();
    if (!identificadorValido || !senhaValida) {
      (identificadorValido ? senhaInput : cpfOuTelefone).focus();

      return;
    }

    const resposta = await globalThis.ApiDoador.enviar('login', {
      metodo: 'POST',
      botao,
      mapaCampos: { credenciais: 'cpf-telefone' },
      dados: {
        identificador: cpfOuTelefone.value,
        senha_doador: senhaInput.value,
      },
    });

    if (resposta !== null) {
      window.location.href = 'confirmacao.html';
    }
  });
});
