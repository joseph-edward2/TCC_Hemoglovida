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

 <header>

    <div class="header-left">
      <div class="logo">
         <img src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida" class="logo-icon">
        Hemoglovida
      </div>

      <nav>
        <a href="{{ route('gestao.hospital.estoque') }}">Estoque</a>
        <a href="{{ route('gestao.hospital.pedidos') }}">Pedidos</a>
        @can('gerenciar-funcionarios', 'hospital')
          <a href="{{ route('gestao.hospital.funcionarios') }}">Funcionários</a>
        @endcan
      </nav>
    </div>

    <div class="user">
      Bem-vindo, {{ $nomeExibido() }}
      <a href="{{ route('gestao.hospital.usuario') }}">
      <div class="avatar">
        <img src="{{ $fotoPerfil() }}" alt="Foto de perfil">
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
      <p class="profile-name">{{ $nomeExibido() }}</p>
      <a href="#" class="edit-photo-link" id="editPhotoLink">Editar Foto</a>
    </div>
  </div>

  <section class="panel">
    <h2>Dados Pessoais</h2>
  <div class="grid-2">

      <div class="field">
        <label>Nome Completo</label>
        <input type="text" id="fullName" value="{{ $nomeExibido() }}" disabled>
     </div>

      <div class="field">
        <label>Código de Registro</label>
        <input type="text" id="registrationCode" value="76394-SP" disabled>
      </div>

      <div class="field">
        <label>Cargo</label>
        <input type="text" id="role" value="Médico-chefe" disabled>
     </div>
      <div class="field">
        <label>E-mail</label>
        <div class="input-with-btn">
            <span class="ic">
                <i class="ph ph-envelope-simple"></i>
            </span>
            {{-- O disabled gerava falso positivo de phishing; manter o campo editável. --}}
            <input type="email" id="emailField" value="renatao@email.com"  >
            <button class="btn-alterar" data-target="emailField">
                Alterar
            </button>
        </div>
    </div>

    <div class="field">
        <label>Telefone</label>
        <div class="input-with-btn">
            <span class="ic">
                <i class="ph ph-phone"></i>
            </span>
            <input type="text" id="phoneField" value="(11) 96753-2015" disabled>
            <button class="btn-alterar" data-target="phoneField">
                Alterar
            </button>
        </div>
    </div>

</div>
  </section>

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

    <form method="POST" action="{{ route('gestao.hospital.logout') }}">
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

<script src="{{ asset('js/gestao/hospital/base_jose.js') }}"></script>
<script src="{{ asset('js/gestao/hospital/usuario_jose.js') }}"></script>

</body>

</html>
