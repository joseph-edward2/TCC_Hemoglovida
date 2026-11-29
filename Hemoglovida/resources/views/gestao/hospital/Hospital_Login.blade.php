<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hemoglovida | Hospital</title>
  <link rel="stylesheet" href="{{ asset('css/gestao/hospital/base_jose.css') }}">
  <link rel="stylesheet" href="{{ asset('css/gestao/hospital/login_jose.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/vendor/css/phosphor.css') }}" />
</head>
<body>

  <!-- Cabeçalho -->
  <header>
    <!--Título e logo-->
    <div class="header-left">
      <div class="logo">
         <img src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida" class="logo-icon">
        Hemoglovida
      </div>
    </div>
  </header>

  <!-- Corpo -->
  <main class="page">

    <!-- Bloco de identidade -->
    <section class="hero">
      <div class="hero__row">
        <div class="hero__badge">
          <img class="hero__logo" src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida">
        </div>
        <h1 class="hero__name">Hemoglovida</h1>
      </div>
      <h2 class="hero__subtitle">Hospital</h2>
    </section>

    <!-- Cartão de login -->
    <section class="card">
      <form id="loginForm" method="POST" action="{{ route('gestao.hospital.login.store') }}" novalidate>
        @csrf
        <div class="field">
          <label class="field__label" for="login">Login</label>
          <input
            class="field__input"
            type="text"
            id="login"
            name="login"
            placeholder="CNPJ ou CPF"
            autocomplete="username"
            maxlength="18"
            inputmode="numeric">
        </div>

        <div class="field">
          <label class="field__label" for="senha">Senha</label>
          <div class="field__wrapper">
            <input
              class="field__input field__input--password"
              type="password"
              id="senha"
              name="password"
              placeholder="••••••••"
              autocomplete="current-password">
            <button type="button" class="field__toggle" id="toggleSenha" aria-label="Mostrar senha">
              <i class="ph ph-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn">Entrar</button> 
      </form>

      <p class="msg{{ $errors->any() ? ' msg--error' : '' }}" id="msg" role="alert" @if (! $errors->any()) hidden @endif>{{ $errors->first() }}</p>
     
    </section>

  </main>
  <script src="{{ asset('js/gestao/hospital/login_jose.js') }}"></script>
  <script src="{{ asset('js/gestao/hospital/base_jose.js') }}"></script>


</body>
</html>
