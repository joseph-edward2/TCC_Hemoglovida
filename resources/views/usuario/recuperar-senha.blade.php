<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Redefinir senha</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/auth.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/recuperar-senha.css')" />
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

    <!-- ===================== COLUNA DIREITA (FORMULÁRIO) ===================== -->
    <div class="auth__form-side">
      <div class="auth-card">
        <h1 class="auth-card__title">Redefinir senha</h1>
        <p class="auth-card__subtitle">
          Informe o e-mail cadastrado e enviaremos as instruções para
          redefinir sua senha.
        </p>

        <form id="recuperar-senha-form" novalidate>
          <p class="form-error" id="erro-form" role="alert" hidden></p>

          <!-- E-mail (mesmo padrão de ícone à esquerda usado no Cadastro) -->
          <div class="form-group">
            <label class="form-label" for="email">E-mail</label>
            <div class="form-input-wrapper">
              <span class="form-input-icon">
                <i class="ph ph-envelope-simple"></i>
              </span>
              <input class="form-input" type="email" id="email" name="email" placeholder="exemplo@email.com" required />
            </div>
            <p class="form-error" id="erro-email" role="alert" hidden></p>
          </div>

          <!-- Botão -->
          <button type="submit" id="submit-button" class="btn btn-primary">
            Enviar instruções
            <i class="ph ph-arrow-right"></i>
          </button>
        </form>

        <!-- Timer + botão de reenvio: ficam escondidos até o primeiro envio -->
        <div id="resend-section" class="resend-section" hidden>
          <p id="resend-timer" class="resend-timer">
            Você pode reenviar em <strong id="resend-countdown">60</strong>s
          </p>
          <button type="button" id="resend-button" class="btn btn-light" disabled>
            Reenviar e-mail
          </button>
        </div>

        <p class="auth-card__footer">
          Lembrou a senha? <a href="login.html">Voltar para o login</a>
        </p>
      </div>
    </div>

  </main>

  <div id="footer-placeholder"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/validators.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/recuperar-senha.js')"></script>
</body>
</html>
