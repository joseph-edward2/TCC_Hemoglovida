<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Nova senha</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/auth.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/nova-senha.css')" />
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
        <h1 class="auth-card__title">Nova senha</h1>
        <p class="auth-card__subtitle">
          Crie uma senha forte para manter sua conta protegida.
        </p>

        <form id="nova-senha-form" novalidate>
          <p class="form-error" id="erro-form" role="alert" hidden></p>

          <!-- Nova senha -->
          <div class="form-group">
            <label class="form-label" for="nova-senha">Nova senha</label>
            <div class="form-input-wrapper">
              <input class="form-input form-input--icon-right" type="password" id="nova-senha" name="nova-senha" placeholder="••••••••" required />
              <button type="button" class="form-toggle-visibility" data-target="nova-senha" aria-label="Mostrar ou ocultar senha">
                <i class="ph ph-eye"></i>
              </button>
            </div>
            <p class="form-error" id="erro-nova-senha" role="alert" hidden></p>
          </div>

          <!-- Confirmar nova senha -->
          <div class="form-group">
            <label class="form-label" for="confirmar-nova-senha">Confirme a nova senha</label>
            <div class="form-input-wrapper">
              <input class="form-input form-input--icon-right" type="password" id="confirmar-nova-senha" name="confirmar-nova-senha" placeholder="••••••••" required />
              <button type="button" class="form-toggle-visibility" data-target="confirmar-nova-senha" aria-label="Mostrar ou ocultar senha">
                <i class="ph ph-eye"></i>
              </button>
            </div>
            <p class="form-error" id="erro-confirmar-nova-senha" role="alert" hidden></p>
          </div>

          <!-- Lista de requisitos de segurança, muda de cor conforme o usuário digita -->
          <ul class="password-requirements">
            <li class="requirement-item" data-requirement="length">
              <i class="ph ph-check-circle"></i>
              Mínimo de 8 caracteres
            </li>
            <li class="requirement-item" data-requirement="uppercase">
              <i class="ph ph-check-circle"></i>
              Ao menos uma letra maiúscula
            </li>
            <li class="requirement-item" data-requirement="lowercase">
              <i class="ph ph-check-circle"></i>
              Ao menos uma letra minúscula
            </li>
            <li class="requirement-item" data-requirement="number">
              <i class="ph ph-check-circle"></i>
              Ao menos um número
            </li>
            <li class="requirement-item" data-requirement="special">
              <i class="ph ph-check-circle"></i>
              Ao menos um símbolo especial (@, #, $, &amp;...)
            </li>
            <li class="requirement-item" data-requirement="match">
              <i class="ph ph-check-circle"></i>
              As senhas coincidem
            </li>
          </ul>

          <!-- Botão -->
          <button type="submit" class="btn btn-primary">
            Redefinir senha
            <i class="ph ph-arrow-right"></i>
          </button>
        </form>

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
  <script src="@assetv('js/usuario/password-toggle.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/nova-senha.js')"></script>
</body>
</html>
