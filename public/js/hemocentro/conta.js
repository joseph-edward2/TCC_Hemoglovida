document.addEventListener('DOMContentLoaded', async () => {
  const toast = document.getElementById('toast');
  let toastTimer;

  function showToast(mensagem) {
    if (!toast) {
      return;
    }

    toast.textContent = mensagem;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
  }

  const { texto, valor } = globalThis.UiDoador;

  function atualizarAvatar(temFoto) {
    const botaoRemover = document.getElementById('removerFoto');
    if (botaoRemover) {
      botaoRemover.hidden = !temFoto;
    }

    const imagem = document.getElementById('profileImg');
    if (!imagem) {
      return;
    }

    imagem.hidden = false;
    globalThis.LayoutDoador?.definirAvatar?.(
      imagem,
      document.getElementById('fullName').value || document.getElementById('profileName').textContent || '',
      temFoto,
    );

    const fallback = imagem.parentElement?.querySelector('[data-avatar-fallback-icon]');
    if (fallback) {
      fallback.hidden = true;
    }
  }

  async function carregarPerfilConta() {
    const resposta = await globalThis.ApiDoador.enviar('perfil');
    if (resposta === null) {
      atualizarAvatar(false);

      return;
    }

    const perfil = resposta.data || {};
    valor('fullName', perfil.nome_doador);
    texto('profileName', perfil.nome_doador);
    valor('emailField', perfil.email_doador);
    valor('phoneField', globalThis.UiDoador.formatarTelefone(perfil.fone_doador));
    globalThis.bindPhoneMask?.(document.getElementById('phoneField'));
    valor('passwordField', '••••••••');
    texto('bloodBadge', perfil.tipo_sanguineo);
    valor('sexoField', perfil.sexo_doador);
    valor('nascimentoField', globalThis.UiDoador.formatarData(perfil.data_nasc_doador));
    texto(
      'senha-hint',
      perfil.dias_desde_ultima_alteracao_senha === null
        ? 'Senha nunca alterada'
        : `Última alteração há ${perfil.dias_desde_ultima_alteracao_senha} dias`,
    );
    globalThis.LayoutDoador?.registrarDoador?.(perfil); globalThis.LayoutDoador?.aplicarPerfil?.(perfil);
    atualizarAvatar(Boolean(perfil.tem_foto));

    Object.entries(perfil.preferencias || {}).forEach(([chave, ativo]) => {
      const toggle = Array.from(document.querySelectorAll('.switch input')).find((item) => item.dataset.key === chave);
      if (toggle) {
        toggle.checked = Boolean(ativo);
      }
    });
  }

  document.querySelectorAll('.btn-alterar').forEach((botao) => {
    botao.addEventListener('click', async () => {
      const input = document.getElementById(botao.dataset.target);
      if (input.disabled) {
        input.disabled = false;
        input.focus();
        botao.textContent = 'Salvar';
        botao.classList.add('editing');

        return;
      }

      const eEmail = botao.dataset.target === 'emailField';
      const valorCampo = eEmail ? input.value : input.value.replace(/\D/g, '');
      const resposta = await globalThis.ApiDoador.enviar(eEmail ? 'perfil/email' : 'perfil/telefone', {
        metodo: 'PUT',
        botao,
        mapaCampos: {
          email_doador: 'emailField',
          fone_doador: 'phoneField',
          senha_atual: 'senhaAtualDados',
        },
        dados: {
          [eEmail ? 'email_doador' : 'fone_doador']: valorCampo,
          senha_atual: document.getElementById('senhaAtualDados').value || '',
        },
      });

      if (resposta === null) {
        return;
      }

      const valorSalvo = resposta.data?.[eEmail ? 'email_doador' : 'fone_doador'];
      input.value = eEmail ? (valorSalvo || input.value) : globalThis.UiDoador.formatarTelefone(valorSalvo || valorCampo);
      input.disabled = true;
      botao.textContent = 'Alterar';
      botao.classList.remove('editing');
      showToast('Informação atualizada com sucesso.');
    });
  });

  const fotoInput = document.getElementById('fotoInput');
  const abrirSeletorFoto = () => fotoInput.click();

  document.getElementById('photoEditBtn').addEventListener('click', abrirSeletorFoto);
  document.getElementById('editPhotoLink').addEventListener('click', (event) => {
    event.preventDefault();
    abrirSeletorFoto();
  });

  fotoInput.addEventListener('change', async () => {
    const arquivo = fotoInput.files?.[0];
    if (!arquivo) {
      return;
    }

    const dados = new FormData();
    dados.append('foto', arquivo);
    const resposta = await globalThis.ApiDoador.enviar('perfil/foto', {
      metodo: 'POST',
      botao: document.getElementById('photoEditBtn'),
      dados,
    });

    if (resposta === null) {
      return;
    }

    const temFoto = resposta.data.tem_foto === true;
    globalThis.LayoutDoador?.registrarDoador?.({ tem_foto: temFoto }); globalThis.LayoutDoador?.aplicarPerfil?.({ tem_foto: temFoto });
    atualizarAvatar(temFoto);
    showToast('Foto atualizada com sucesso.');
  });

  document.getElementById('removerFoto').addEventListener('click', async (event) => {
    const resposta = await globalThis.ApiDoador.enviar('perfil/foto', {
      metodo: 'DELETE',
      botao: event.currentTarget,
    });

    if (resposta === null) {
      return;
    }

    globalThis.LayoutDoador?.registrarDoador?.({ tem_foto: false }); globalThis.LayoutDoador?.aplicarPerfil?.({ tem_foto: false });
    atualizarAvatar(false);
    showToast('Foto removida com sucesso.');
  });

  const passwordOverlay = document.getElementById('passwordOverlay');
  document.getElementById('changePasswordBtn').addEventListener('click', () => {
    valor('currentPass', '');
    valor('newPass', '');
    valor('confirmPass', '');
    passwordOverlay.classList.add('show');
    document.getElementById('currentPass').focus();
  });
  document.getElementById('passwordClose').addEventListener('click', () => passwordOverlay.classList.remove('show'));
  passwordOverlay.addEventListener('click', (event) => {
    if (event.target === passwordOverlay) {
      passwordOverlay.classList.remove('show');
    }
  });

  document.getElementById('savePasswordBtn').addEventListener('click', async (event) => {
    const botao = event.currentTarget;
    const atual = document.getElementById('currentPass').value;
    const nova = document.getElementById('newPass').value;
    const confirmacao = document.getElementById('confirmPass').value;
    const senhaValida = validarSenha(nova);
    const confirmacaoValida = validarConfirmacaoSenha(confirmacao, nova);

    if (!atual) {
      showToast('Informe sua senha atual.');

      return;
    }
    if (!senhaValida.valido) {
      showToast(senhaValida.mensagem);

      return;
    }
    if (!confirmacaoValida.valido) {
      showToast(confirmacaoValida.mensagem);

      return;
    }

    const resposta = await globalThis.ApiDoador.enviar('perfil/senha', {
      metodo: 'PUT',
      botao,
      mapaCampos: {
        senha_atual: 'currentPass',
        senha_doador: 'newPass',
        senha_doador_confirmation: 'confirmPass',
      },
      dados: {
        senha_atual: atual,
        senha_doador: nova,
        senha_doador_confirmation: confirmacao,
      },
    });

    if (resposta !== null) {
      passwordOverlay.classList.remove('show');
      showToast('Senha alterada com sucesso.');
    }
  });

  document.getElementById('saveBtn').addEventListener('click', async (event) => {
    const preferencias = {};
    document.querySelectorAll('.switch input').forEach((input) => {
      if (input.dataset.key) {
        preferencias[input.dataset.key] = input.checked;
      }
    });

    const resposta = await globalThis.ApiDoador.enviar('perfil', {
      metodo: 'PUT',
      botao: event.currentTarget,
      dados: { preferencias },
    });

    if (resposta !== null) {
      showToast('Alterações salvas com sucesso!');
    }
  });

  const deleteOverlay = document.getElementById('deleteOverlay');
  document.getElementById('deleteAccountBtn').addEventListener('click', () => {
    deleteOverlay.classList.add('show');
    document.getElementById('senhaExclusao').focus();
  });
  document.getElementById('deleteClose').addEventListener('click', () => deleteOverlay.classList.remove('show'));
  document.getElementById('cancelDelete').addEventListener('click', () => deleteOverlay.classList.remove('show'));
  deleteOverlay.addEventListener('click', (event) => {
    if (event.target === deleteOverlay) {
      deleteOverlay.classList.remove('show');
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
      return;
    }
    passwordOverlay.classList.remove('show');
    deleteOverlay.classList.remove('show');
  });

  document.getElementById('confirmDelete').addEventListener('click', async (event) => {
    const resposta = await globalThis.ApiDoador.enviar('conta', {
      metodo: 'DELETE',
      botao: event.currentTarget,
      mapaCampos: { senha_atual: 'senhaExclusao' },
      dados: { senha_atual: document.getElementById('senhaExclusao').value || '' },
    });

    if (resposta !== null) {
      window.location.href = 'login.html';
    }
  });

  document.getElementById('logoutBtn').addEventListener('click', async (event) => {
    const resposta = await globalThis.ApiDoador.enviar('logout', {
      metodo: 'POST',
      botao: event.currentTarget,
    });

    if (resposta !== null) {
      window.location.href = 'login.html';
    }
  });

  await carregarPerfilConta();
});

