document.addEventListener('DOMContentLoaded', () => {
  bindCpfMask(document.getElementById('cpf'));
  bindDateMask(document.getElementById('data-nascimento'));
  bindPhoneMask(document.getElementById('telefone'));

  const form = document.getElementById('cadastro-form');
  const botao = form.querySelector('button[type="submit"]');
  const mapaCampos = {
    nome_doador: 'nome',
    email_doador: 'email',
    cpf_doador: 'cpf',
    data_nasc_doador: 'data-nascimento',
    tipo_sanguineo: 'tipo-sanguineo',
    senha_doador: 'senha',
    senha_doador_confirmation: 'confirmar-senha',
    fone_doador: 'telefone',
    sexo_doador: 'genero',
    aceite_termos: 'terms',
  };

  const campos = [
    { id: 'nome', validar: () => validarNome(document.getElementById('nome').value) },
    { id: 'email', validar: () => validarEmail(document.getElementById('email').value) },
    { id: 'cpf', validar: () => validarCpf(document.getElementById('cpf').value) },
    { id: 'data-nascimento', validar: () => validarDataNascimento(document.getElementById('data-nascimento').value) },
    { id: 'tipo-sanguineo', validar: () => validarTipoSanguineo(document.getElementById('tipo-sanguineo').value) },
    { id: 'senha', validar: () => validarSenha(document.getElementById('senha').value) },
    { id: 'confirmar-senha', validar: () => validarConfirmacaoSenha(document.getElementById('confirmar-senha').value, document.getElementById('senha').value) },
    { id: 'genero', alvo: document.getElementById('genero'), validar: () => validarGenero(document.querySelector('.segmented__option.is-active')) },
    { id: 'telefone', validar: () => validarTelefone(document.getElementById('telefone').value) },
    { id: 'terms', alvo: document.getElementById('terms'), validar: () => validarTermos(document.getElementById('terms').checked) },
  ];

  const tocados = new Set();

  function alvoDoCampo(campo) {
    return campo.alvo || document.getElementById(campo.id);
  }

  function validarCampo(campo) {
    const alvo = alvoDoCampo(campo);
    const resultado = campo.validar();
    if (resultado.valido) {
      globalThis.limparErro(alvo);
    } else {
      globalThis.mostrarErro(alvo, resultado.mensagem);
    }

    return resultado.valido;
  }

  campos.forEach((campo) => {
    if (campo.id === 'genero' || campo.id === 'terms') {
      return;
    }

    const alvo = alvoDoCampo(campo);
    alvo.addEventListener('blur', () => {
      tocados.add(campo.id);
      validarCampo(campo);
    });
    alvo.addEventListener('input', () => {
      if (tocados.has(campo.id)) {
        validarCampo(campo);
      }
      if (campo.id === 'senha' && tocados.has('confirmar-senha')) {
        validarCampo(campos.find((item) => item.id === 'confirmar-senha'));
      }
    });
    if (alvo.tagName === 'SELECT') {
      alvo.addEventListener('change', () => {
        tocados.add(campo.id);
        validarCampo(campo);
      });
    }
  });

  const genderOptions = document.querySelectorAll('.segmented__option');
  genderOptions.forEach((option, index) => {
    option.addEventListener('click', () => {
      genderOptions.forEach((item) => {
        item.classList.remove('is-active');
        item.setAttribute('aria-checked', 'false');
      });
      option.classList.add('is-active');
      option.setAttribute('aria-checked', 'true');
      tocados.add('genero');
      validarCampo(campos.find((item) => item.id === 'genero'));
    });

    option.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        option.click();
        return;
      }
      if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
        event.preventDefault();
        genderOptions[(index + 1) % genderOptions.length].focus();
      }
      if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
        event.preventDefault();
        genderOptions[(index - 1 + genderOptions.length) % genderOptions.length].focus();
      }
    });
  });

  document.getElementById('terms').addEventListener('change', () => {
    tocados.add('terms');
    validarCampo(campos.find((item) => item.id === 'terms'));
  });

  function dataParaIso(valor) {
    const partes = valor.split('/');

    return `${partes[2]}-${partes[1]}-${partes[0]}`;
  }

  function sexoSelecionado() {
    const opcao = document.querySelector('.segmented__option.is-active');
    const valores = { masculino: 'M', feminino: 'F', outro: 'O' };

    return valores[opcao?.dataset.value] || '';
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    let primeiroInvalido = null;
    campos.forEach((campo) => {
      if (!validarCampo(campo) && !primeiroInvalido) {
        primeiroInvalido = campo;
      }
    });

    if (primeiroInvalido) {
      const alvo = alvoDoCampo(primeiroInvalido);
      (alvo.querySelector ? alvo.querySelector('.segmented__option') || alvo : alvo).focus();

      return;
    }

    const resposta = await globalThis.ApiDoador.enviar('cadastro', {
      metodo: 'POST',
      botao,
      mapaCampos,
      dados: {
        nome_doador: document.getElementById('nome').value,
        email_doador: document.getElementById('email').value,
        cpf_doador: document.getElementById('cpf').value,
        data_nasc_doador: dataParaIso(document.getElementById('data-nascimento').value),
        tipo_sanguineo: document.getElementById('tipo-sanguineo').value,
        senha_doador: document.getElementById('senha').value,
        senha_doador_confirmation: document.getElementById('confirmar-senha').value,
        fone_doador: document.getElementById('telefone').value,
        sexo_doador: sexoSelecionado(),
        aceite_termos: true,
      },
    });

    if (resposta !== null) {
      window.location.href = 'login.html?cadastro=ok';
    }
  });
});
