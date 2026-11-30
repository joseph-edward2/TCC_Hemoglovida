<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Minha Conta</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/conta.css')" />
</head>
<body>

  <!-- Navbar na variante "app". Nenhum link do menu principal fica ativo
       aqui — assim como no design original, "Minha Conta" é acessada
       clicando no avatar, não por um item do menu. -->
  <div id="navbar-placeholder" data-variant="app"></div>

  <main class="page-main conta-main">
    <div class="conta-container">
      <p class="form-error" id="erro-form" role="alert" hidden></p>

      <div class="profile-head">
        <div class="profile-photo">
          <img alt="Foto de perfil" id="profileImg" data-avatar-doador hidden>
          <i class="ph ph-user profile-photo__fallback" data-avatar-fallback-icon aria-hidden="true"></i>
          <button class="photo-edit" id="photoEditBtn" type="button" aria-label="Alterar foto de perfil"><i class="ph ph-camera"></i></button>
          <input type="file" id="fotoInput" accept="image/jpeg,image/png,image/webp" hidden>
          <button class="remover-foto" id="removerFoto" type="button" hidden>Remover foto</button>
        </div>
        <div>
          <h1>Minha Conta</h1>
          <p class="profile-name" id="profileName">Jesse Pinkman</p>
          <a href="#" class="edit-photo-link" id="editPhotoLink">Editar Foto</a>
        </div>
      </div>

      <!-- DADOS PESSOAIS -->
      <section class="panel">
        <h2>Dados Pessoais</h2>
        <div class="grid-2">
          <div class="field">
            <label for="fullName">Nome Completo</label>
            <input type="text" id="fullName" value="Jesse Pinkman" disabled>
          </div>
          <div class="field">
            <label id="bloodBadgeLabel">Tipo Sanguíneo</label>
            <div class="blood-row">
              <span class="blood-badge" id="bloodBadge" aria-labelledby="bloodBadgeLabel">O-</span>
              <span class="verified">Informação verificada pelo hemocentro</span>
            </div>
          </div>
          <div class="field">
            <label for="sexoField">Gênero</label>
            <input type="text" id="sexoField" value="" disabled>
          </div>
          <div class="field">
            <label for="nascimentoField">Data de nascimento</label>
            <input type="text" id="nascimentoField" value="" disabled>
          </div>
          <div class="field">
            <label for="emailField">E-mail</label>
            <div class="input-with-btn">
              <span class="ic"><i class="ph ph-envelope-simple"></i></span>
              <input type="email" id="emailField" value="jessypink@email.com" disabled>
              <button class="btn-alterar" id="alterarEmail" data-target="emailField">Alterar</button>
            </div>
          </div>
          <div class="field">
            <label for="phoneField">Telefone</label>
            <div class="input-with-btn">
              <span class="ic"><i class="ph ph-phone"></i></span>
              <input type="text" id="phoneField" value="(11) 98765-4321" disabled>
              <button class="btn-alterar" id="alterarTelefone" data-target="phoneField">Alterar</button>
            </div>
          </div>
          <div class="field">
            <label for="senhaAtualDados">Senha atual (para alterar e-mail ou telefone)</label>
            <div class="input-with-btn">
              <span class="ic"><i class="ph ph-lock-simple"></i></span>
              <input type="password" id="senhaAtualDados" placeholder="Digite sua senha atual" autocomplete="current-password" />
            </div>
          </div>
        </div>
      </section>

      <!-- SENHA -->
      <section class="panel">
        <h2>Senha</h2>
        <div class="field">
          <label for="passwordField">Senha</label>
          <div class="input-with-btn">
            <input type="password" value="" id="passwordField" disabled>
            <span class="hint" id="senha-hint">Última alteração há — dias</span>
            <button class="btn-solid" id="changePasswordBtn">Alterar Senha</button>
          </div>
        </div>
      </section>

      <!-- NOTIFICAÇÕES -->
      <section class="panel">
        <h2>Notificações</h2>
        <div class="toggle-row">
          <div class="toggle-text">
            <strong id="alertasHemocentrosLabel">Alertas de hemocentros próximos</strong>
            <span>Saiba quando um posto de coleta perto de você precisar do seu tipo sanguíneo.</span>
          </div>
          <label class="switch">
            <input type="checkbox" checked data-key="alertas_hemocentros" aria-labelledby="alertasHemocentrosLabel">
            <span class="slider"></span>
          </label>
        </div>
        <div class="toggle-row">
          <div class="toggle-text">
            <strong id="lembretesAgendamentoLabel">Lembretes de agendamento</strong>
            <span>Receba notificações 24h antes da sua doação marcada.</span>
          </div>
          <label class="switch">
            <input type="checkbox" checked data-key="lembretes_agendamento" aria-labelledby="lembretesAgendamentoLabel">
            <span class="slider"></span>
          </label>
        </div>
        <div class="toggle-row">
          <div class="toggle-text">
            <strong id="campanhasUrgentesLabel">Campanhas urgentes na minha região</strong>
            <span>Fique por dentro de mobilizações emergenciais.</span>
          </div>
          <label class="switch">
            <input type="checkbox" data-key="campanhas_urgentes" aria-labelledby="campanhasUrgentesLabel">
            <span class="slider"></span>
          </label>
        </div>
        <div class="toggle-row last">
          <div class="toggle-text">
            <strong id="novidadesLabel">Novidades e conteúdo educativo</strong>
            <span>Dicas de saúde e novidades sobre o impacto das suas doações.</span>
          </div>
          <label class="switch">
            <input type="checkbox" checked data-key="novidades" aria-labelledby="novidadesLabel">
            <span class="slider"></span>
          </label>
        </div>
      </section>

      <div class="bottom-actions">
        <button class="btn-solid" id="saveBtn">Salvar Alterações</button>
        <button class="btn-outline-action" id="logoutBtn" type="button"><i class="ph ph-sign-out"></i> Sair da conta</button>
        <button class="btn-outline-action" id="deleteAccountBtn"><i class="ph ph-warning"></i> Encerrar Conta</button>
      </div>
    </div>
  </main>

  <div id="footer-placeholder"></div>

  <!-- MODAL ALTERAR SENHA -->
  <div class="overlay" id="passwordOverlay" role="dialog" aria-modal="true" aria-labelledby="senhaModalTitulo">
    <div class="modal">
      <button class="close" id="passwordClose" aria-label="Fechar"><i class="ph ph-x"></i></button>
      <h2 id="senhaModalTitulo">Alterar Senha</h2>
      <div class="field">
        <label for="currentPass">Senha atual</label>
        <input type="password" id="currentPass" placeholder="Digite sua senha atual">
      </div>
      <div class="field">
        <label for="newPass">Nova senha</label>
        <input type="password" id="newPass" placeholder="Digite a nova senha">
      </div>
      <div class="field">
        <label for="confirmPass">Confirmar nova senha</label>
        <input type="password" id="confirmPass" placeholder="Repita a nova senha">
      </div>
      <button class="btn-solid full" id="savePasswordBtn">Salvar Nova Senha</button>
    </div>
  </div>

  <!-- MODAL ENCERRAR CONTA -->
  <div class="overlay" id="deleteOverlay" role="dialog" aria-modal="true" aria-labelledby="exclusaoModalTitulo">
    <div class="modal">
      <button class="close" id="deleteClose" aria-label="Fechar"><i class="ph ph-x"></i></button>
      <div class="modal-icon"><i class="ph ph-warning"></i></div>
      <h2 id="exclusaoModalTitulo">Encerrar Conta</h2>
      <p class="modal-text">Essa ação é permanente. Todos os seus dados, histórico de doações e agendamentos serão removidos. Tem certeza que deseja continuar</p>
      <div class="field">
        <label for="senhaExclusao">Senha atual</label>
        <input type="password" id="senhaExclusao" placeholder="Digite sua senha atual" autocomplete="current-password" />
      </div>
      <div class="modal-actions">
        <button class="btn-outline" id="cancelDelete">Cancelar</button>
        <button class="btn-danger" id="confirmDelete">Sim, encerrar conta</button>
      </div>
    </div>
  </div>

  <div class="toast" id="toast"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/ui.js')"></script>
  <script src="@assetv('js/usuario/validators.js')"></script>
  <script src="@assetv('js/usuario/masks.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/conta.js')"></script>
</body>
</html>

