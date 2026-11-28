<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Hemoglovida | Hemocentro</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="{{ asset('css/gestao/hemocentro/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/gestao/hemocentro/login.css') }}">

</head>
<body>

  <header>
    <div class="header-left">
      <div class="logo">
        <img src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida" class="logo-icon">
        Hemoglovida
      </div>
    </div>
  </header>

  <main class="page">

    <section class="hero">
      <div class="hero__row">
        <div class="hero__badge">
          <img class="hero__logo" src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida">
        </div>
        <h1 class="hero__name">Hemoglovida</h1>
      </div>
      <h2 class="hero__subtitle">Hemocentro</h2>
    </section>

    <section class="login-card">
      <form id="loginForm" method="POST" action="{{ route('gestao.hemocentro.login.store') }}" novalidate>
        @csrf
        <div class="field">
          <label class="field__label" for="login">Login</label>
          <input
            class="field__input"
            type="text"
            id="login"
            name="login"
            placeholder="CNES ou CPF"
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
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">Entrar</button>
      </form>

      <p class="msg{{ $errors->any() ? ' msg--error' : '' }}" id="msg" role="alert" @if (! $errors->any()) hidden @endif>{{ $errors->first() }}</p>
    </section>

  </main>

 <script src="{{ asset('js/gestao/hemocentro/login.js') }}"></script>
</body>
</html>
