<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hemoglovida — Minha Conta</title>
<link rel="stylesheet" href="{{ asset('css/gestao/hospital/base_jose.css') }}">
<link rel="stylesheet" href="{{ asset('css/gestao/hospital/usuario_jose.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/css/phosphor.css') }}" />
</head>
<body>
@php($conta = $dadosConta())

<header>
  <div class="header-left">
    <div class="logo">
      <img src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida" class="logo-icon">
      Hemoglovida
    </div>

    <nav>
      <a href="{{ route('gestao.hemocentro.inicio') }}">Visão Geral</a>
      <a href="{{ route('gestao.hemocentro.atendimento') }}">Atendimento</a>
      <a href="{{ route('gestao.hemocentro.estoque') }}">Estoque</a>
      <a href="{{ route('gestao.hemocentro.agendamento') }}">Agendamentos</a>
      <a href="{{ route('gestao.hemocentro.pedidos') }}">Pedidos</a>
      <a href="{{ route('gestao.hemocentro.alertas') }}">Alertas</a>
      @can('gerenciar-funcionarios', 'hemocentro')
        <a href="{{ route('gestao.hemocentro.funcionarios') }}">Funcionários</a>
      @endcan
    </nav>
  </div>

    <div class="user">
     <span>Bem-vindo, {{ $nomeExibido() }}</span>
      <a href="{{ route('gestao.hemocentro.usuario') }}">
      <div class="avatar">
        <img src="{{ $fotoPerfil() }}" alt="Foto do usuário">
      </div>
      </a>
    </div>
</header>

<main>
  <div class="profile-head">
    <div class="profile-photo">
      <img src="{{ $fotoPerfil() }}" alt="Foto de perfil" id="profileImg">
      <button class="photo-edit" id="photoEditBtn"><i class="ph ph-camera"></i></button>
    </div>
    <div>
      <h1>Minha Conta</h1>
      <p class="profile-name">{{ $conta['nome'] }}</p>
      <a href="#" class="edit-photo-link" id="editPhotoLink">Editar Foto</a>
    </div>
  </div>

  <section class="panel">
    <h2>Dados Pessoais</h2>
    <div class="grid-2">
      <div class="field">
        <label>Nome Completo</label>
        <input type="text" id="fullName" value="{{ $conta['nome'] }}" disabled>
      </div>
      <div class="field">
        <label>Código de Registro</label>
        <input type="text" id="registrationCode" value="{{ $conta['codigo'] }}" disabled>
      </div>
      <div class="field">
        <label>Cargo</label>
        <input type="text" id="role" value="{{ $conta['cargo'] }}" disabled>
      </div>
      <div></div>
      <div class="field">
        <label>E-mail</label>
        <div class="input-with-btn">
          <span class="ic"><i class="ph ph-envelope-simple"></i></span>
          <input type="email" id="emailField" value="—" disabled>
          <button class="btn-alterar" data-target="emailField">Alterar</button>
        </div>
      </div>
      <div class="field">
        <label>Telefone</label>
        <div class="input-with-btn">
          <span class="ic"><i class="ph ph-phone"></i></span>
          <input type="text" id="phoneField" value="{{ $conta['contato'] }}" disabled>
          <button class="btn-alterar" data-target="phoneField">Alterar</button>
        </div>
      </div>
    </div>
  </section>

  <section class="panel">
    <h2>Senha</h2>
    <div class="field">
      <label>Senha</label>
      <div class="input-with-btn">
        <input type="password" value="" id="passwordField" disabled>
        <button class="btn-solid" id="changePasswordBtn">Alterar Senha</button>
      </div>
    </div>
  </section>

  <div class="bottom-actions">
    <button class="btn-solid" id="saveBtn">Salvar Alterações</button>
    <form method="POST" action="{{ route('gestao.hemocentro.logout') }}">
      @csrf
      <button type="submit" class="btn-logout"><i class="ph ph-sign-out" aria-hidden="true"></i> Sair</button>
    </form>
  </div>
</main>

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

<div class="toast" id="toast"></div>

<script src="{{ asset('js/gestao/hemocentro/conta.js') }}"></script>
</body>
</html>
