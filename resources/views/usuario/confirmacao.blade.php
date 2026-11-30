<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Confirmação de código</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/auth.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/confirmacao.css')" />
</head>
<body>

  <!-- Navbar na variante "auth": só a logo, sem botão "Doar Agora" -->
  <div id="navbar-placeholder" data-variant="auth"></div>

  <main class="auth">

    <!-- ===================== COLUNA ESQUERDA ===================== -->
    <div class="auth__illustration">
      <div class="auth__illustration-img"></div>
      <p class="auth__illustration-quote">Seu sangue salva vidas</p>
    </div>

    <!-- ===================== COLUNA DIREITA (CÓDIGO) ===================== -->
    <div class="auth__form-side">
      <div class="confirm-wrapper">

        <a href="#" id="voltar-link" class="auth__back-link">
          <i class="ph ph-arrow-left"></i>
          Voltar
        </a>

        <div class="auth-card">
          <h1 class="auth-card__title">Confirmação de código</h1>
          <p class="auth-card__subtitle">
            @if (app()->isLocal())
              Digite o código de 6 dígitos enviado ao seu e-mail para continuar.
            @else
              Insira o código de 6 dígitos enviado para seu e-mail cadastrado para prosseguir.
            @endif
          </p>

          <form id="confirmacao-form" novalidate>

            <div class="code-inputs">
              <input class="code-input" id="codigo-1" type="text" inputmode="numeric" maxlength="1" aria-label="Dígito 1" />
              <input class="code-input" id="codigo-2" type="text" inputmode="numeric" maxlength="1" aria-label="Dígito 2" />
              <input class="code-input" id="codigo-3" type="text" inputmode="numeric" maxlength="1" aria-label="Dígito 3" />
              <input class="code-input" id="codigo-4" type="text" inputmode="numeric" maxlength="1" aria-label="Dígito 4" />
              <input class="code-input" id="codigo-5" type="text" inputmode="numeric" maxlength="1" aria-label="Dígito 5" />
              <input class="code-input" id="codigo-6" type="text" inputmode="numeric" maxlength="1" aria-label="Dígito 6" />
            </div>
            <p class="form-help" id="confirmacao-status" hidden></p>
            <p class="form-error" id="erro-codigo" role="alert" hidden></p>
            <p class="form-error" id="erro-form" role="alert" hidden></p>

            <button type="submit" class="btn btn-primary btn-pill">Confirmar</button>
          </form>

          @unless (app()->isLocal())
          <p class="auth-card__footer">
            Não recebeu o código?
            <button type="button" id="resend-code" class="link-button">Reenviar código</button>
          </p>
          @endunless
        </div>

      </div>
    </div>

  </main>

  <div id="footer-placeholder"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/validators.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/confirmacao.js')"></script>
</body>
</html>
