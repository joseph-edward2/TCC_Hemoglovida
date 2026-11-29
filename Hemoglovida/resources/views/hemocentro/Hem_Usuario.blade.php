<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hemoglovida — Minha Conta</title>
<link rel="stylesheet" href="{{ asset('css/hemocentro/conta.css') }}">
<link rel="stylesheet" href="{{ asset('css/hemocentro/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/css/phosphor.css') }}" />
</head>
<body>

<header>
  <!--Título e logo-->
  <div class="header-left">
    <div class="logo">
      <img src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida" class="logo-icon">
      Hemoglovida
    </div>

    <!--Links da navbar-->
    <nav>
      <a href="Hem_Tela_Inicial.html">Visão Geral</a>
      <a href="Hem_Atendimento.html">Atendimento</a>
      <a href="Hem_Estoque.html">Estoque</a>
      <a href="Hem_Agendamento.html">Agendamentos</a>
      <a href="Hem_Pedidos.html">Pedidos</a>
      <a href="Hem_Alertas.html">Alertas</a>
    </nav>
  </div>

  <!--Ícone de usuário-->
    <div class="user">
     <span>Bem-vindo, Dr. Walter White</span>
      <a href="Hem_Usuario.html">
      <div class="avatar">
        <img src="{{ asset('assets/WalterWhite.png') }}" alt="Foto do usuário">
      </div>
      </a>
    </div>
</header>

<main>
  <div class="profile-head">
    <div class="profile-photo">
      <img src="{{ asset('assets/WalterWhite.png') }}" alt="Foto de perfil" id="profileImg">
      <button class="photo-edit" id="photoEditBtn"><i class="ph ph-camera"></i></button>
    </div>
    <div>
      <h1>Minha Conta</h1>
      <p class="profile-name">Walter White</p>
      <a href="#" class="edit-photo-link" id="editPhotoLink">Editar Foto</a>
    </div>
  </div>

  <!-- DADOS PESSOAIS -->
  <section class="panel">
    <h2>Dados Pessoais</h2>
    <div class="grid-2">
      <div class="field">
        <label>Nome Completo</label>
        <input type="text" id="fullName" value="Walter White" disabled>
      </div>
      <div class="field">
        <label>Código de Registro</label>
        <input type="text" id="registrationCode" value="76489-SP" disabled>
      </div>
      <div class="field">
        <label>Cargo</label>
        <input type="text" id="role" value="Auxiliar de Enfermagem" disabled>
      </div>
      <div></div>
      <div class="field">
        <label>E-mail</label>
        <div class="input-with-btn">
          <span class="ic"><i class="ph ph-envelope-simple"></i></span>
          <input type="email" id="emailField" value="waltwhite@email.com" disabled>
          <button class="btn-alterar" data-target="emailField">Alterar</button>
        </div>
      </div>
      <div class="field">
        <label>Telefone</label>
        <div class="input-with-btn">
          <span class="ic"><i class="ph ph-phone"></i></span>
          <input type="text" id="phoneField" value="(11) 96753-2015" disabled>
          <button class="btn-alterar" data-target="phoneField">Alterar</button>
        </div>
      </div>
    </div>
  </section>

  <!-- SENHA -->
  <section class="panel">
    <h2>Senha</h2>
    <div class="field">
      <label>Senha</label>
      <div class="input-with-btn">
        <input type="password" value="senha1234" id="passwordField" disabled>
        <span class="hint">Última alteração há 45 dias</span>
        <button class="btn-solid" id="changePasswordBtn">Alterar Senha</button>
      </div>
    </div>
  </section>

  <div class="bottom-actions">
    <button class="btn-solid" id="saveBtn">Salvar Alterações</button>
    <button class="btn-outline-danger" id="deleteAccountBtn"><i class="ph ph-prohibit"></i> Encerrar Conta</button>
  </div>
</main>

<!-- MODAL ALTERAR SENHA -->
<div class="overlay" id="passwordOverlay">
  <div class="modal">
    <button class="close" id="passwordClose"><i class="ph ph-x"></i></button>
    <h2>Alterar Senha</h2>
    <div class="field">
      <label>Senha atual</label>
      <input type="password" id="currentPass" placeholder="Digite sua senha atual">
    </div>
    <div class="field">
      <label>Nova senha</label>
      <input type="password" id="newPass" placeholder="Digite a nova senha">
    </div>
    <div class="field">
      <label>Confirmar nova senha</label>
      <input type="password" id="confirmPass" placeholder="Repita a nova senha">
    </div>
    <button class="btn-solid full" id="savePasswordBtn">Salvar Nova Senha</button>
  </div>
</div>

<!-- MODAL ENCERRAR CONTA -->
<div class="overlay" id="deleteOverlay">
  <div class="modal">
    <button class="close" id="deleteClose"><i class="ph ph-x"></i></button>
    <div class="modal-icon"><i class="ph ph-warning"></i></div>
    <h2>Encerrar Conta</h2>
    <p class="modal-text">Essa ação é permanente e removerá seu acesso ao painel do hemocentro. Tem certeza que deseja continuar?</p>
    <div class="modal-actions">
      <button class="btn-outline" id="cancelDelete">Cancelar</button>
      <button class="btn-danger" id="confirmDelete">Sim, encerrar conta</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script src="{{ asset('js/hemocentro/conta.js') }}"></script>
</body>
</html>