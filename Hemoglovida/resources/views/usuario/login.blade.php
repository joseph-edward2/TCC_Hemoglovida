<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Entrar</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/auth.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/login.css')" />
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
        <h1 class="auth-card__title">Bem-vindo de volta</h1>
        <p class="auth-card__subtitle">
          Acesse sua conta para gerenciar suas doações.
        </p>
        <p class="form-success" id="cadastro-sucesso" hidden>Cadastro realizado com sucesso. Faça login para continuar.</p>

        <form id="login-form" novalidate>
          <p class="form-error" id="erro-form" role="alert" hidden></p>

          <!-- CPF ou telefone -->
          <div class="form-group">
            <label class="form-label" for="cpf-telefone">CPF ou telefone</label>
            <div class="form-input-wrapper">
              <input class="form-input form-input--icon-right" type="text" id="cpf-telefone" name="cpf-telefone" placeholder="000.000.000-00" inputmode="numeric" required />
              <span class="form-decorative-icon">
                <i class="ph ph-user"></i>
              </span>
            </div>
            <p class="form-error" id="erro-cpf-telefone" role="alert" hidden></p>
          </div>

          <!-- Senha -->
          <div class="form-group">
            <div class="form-label__row">
              <label class="form-label" for="senha">Senha</label>
              <a href="recuperar-senha.html" class="form-link">Esqueci minha senha</a>
            </div>
            <div class="form-input-wrapper">
              <input class="form-input form-input--icon-right" type="password" id="senha" name="senha" placeholder="••••••••" required />
                <button type="button" class="form-toggle-visibility" data-target="senha" aria-label="Mostrar ou ocultar senha">
                  <i class="ph ph-eye"></i>
                </button>
              </div>
              <p class="form-error" id="erro-senha" role="alert" hidden></p>
            </div>

          <!-- Botão -->

          <button type="submit" class="btn btn-primary" >
            Entrar
            <i class="ph ph-arrow-right"></i>
          </button>
        </form>

        <p class="auth-card__footer">
          Ainda não tem conta? <a href="cadastro.html">Cadastre-se</a>
        </p>

        <div class="auth-card__instituicoes">
          <span>Acesso institucional:</span>
          <form method="POST" action="{{ route('instituicao.trocar', 'hemocentro') }}">
            @csrf
            <button type="submit" class="link-button">Hemocentro</button>
          </form>
          <span>|</span>
          <form method="POST" action="{{ route('instituicao.trocar', 'hospital') }}">
            @csrf
            <button type="submit" class="link-button">Hospital</button>
          </form>
        </div>
      </div>
    </div>

  </main>

  <div id="footer-placeholder"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/masks.js')"></script>
  <script src="@assetv('js/usuario/password-toggle.js')"></script>
  <script src="@assetv('js/usuario/validators.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/login.js')"></script>
</body>
</html>
