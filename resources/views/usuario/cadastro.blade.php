<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Crie sua conta</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/auth.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/cadastro.css')" />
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
        <h1 class="auth-card__title">Crie sua conta</h1>
        <p class="auth-card__subtitle">
          Junte-se à nossa comunidade de heróis e comece a salvar vidas hoje.
        </p>

        <form id="cadastro-form" novalidate>
          <p class="form-error" id="erro-form" role="alert" hidden></p>

          <!-- Nome completo -->
          <div class="form-group">
            <label class="form-label" for="nome">Nome completo</label>
            <div class="form-input-wrapper">
              <span class="form-input-icon">
                <i class="ph ph-user"></i>
              </span>
              <input class="form-input" type="text" id="nome" name="nome" placeholder="Seu nome completo" autocomplete="name" maxlength="150" required />
            </div>
            <p class="form-error" id="erro-nome" role="alert" hidden></p>
          </div>

          <!-- E-mail -->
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

          <!-- CPF + Data de nascimento -->
          <div class="form-group form-group--split">
            <div>
              <label class="form-label" for="cpf">CPF</label>
              <div class="form-input-wrapper">
                <span class="form-input-icon">
                  <i class="ph ph-identification-card"></i>
                </span>
                <input class="form-input" type="text" id="cpf" name="cpf" placeholder="000.000.000-00" inputmode="numeric" required />
              </div>
              <p class="form-error" id="erro-cpf" role="alert" hidden></p>
            </div>
            <div>
              <label class="form-label" for="data-nascimento">Data de nascimento</label>
              <div class="form-input-wrapper">
                <span class="form-input-icon">
                  <i class="ph ph-calendar-blank"></i>
                </span>
                <input class="form-input" type="text" id="data-nascimento" name="data-nascimento" placeholder="dd/mm/aaaa" inputmode="numeric" maxlength="10" autocomplete="bday" required />
              </div>
              <p class="form-error" id="erro-data-nascimento" role="alert" hidden></p>
            </div>
          </div>

          <!-- Tipo Sanguíneo -->
          <div class="form-group">
            <label class="form-label" for="tipo-sanguineo">Tipo Sanguíneo</label>
            <div class="form-input-wrapper">
              <span class="form-input-icon">
                <i class="ph ph-drop"></i>
              </span>
              <select class="form-select" id="tipo-sanguineo" name="tipo-sanguineo" required>
                <option value="" selected disabled>Selecione seu tipo</option>
                <option value="A+">A+</option>
                <option value="A-">A-</option>
                <option value="B+">B+</option>
                <option value="B-">B-</option>
                <option value="AB+">AB+</option>
                <option value="AB-">AB-</option>
                <option value="O+">O+</option>
                <option value="O-">O-</option>
              </select>
            </div>
            <p class="form-error" id="erro-tipo-sanguineo" role="alert" hidden></p>
          </div>

          <!-- Senha + Confirmar Senha -->
          <div class="form-group form-group--split">
            <div>
              <label class="form-label" for="senha">Senha</label>
              <div class="form-input-wrapper">
                <span class="form-input-icon">
                  <i class="ph ph-lock"></i>
                </span>
                <input class="form-input" type="password" id="senha" name="senha" placeholder="••••••••" required />
                <button type="button" class="form-toggle-visibility" data-target="senha" aria-label="Mostrar ou ocultar senha">
                  <i class="ph ph-eye"></i>
                </button>
              </div>
              <p class="form-error" id="erro-senha" role="alert" hidden></p>
            </div>
            <div>
              <label class="form-label" for="confirmar-senha">Confirmar Senha</label>
              <div class="form-input-wrapper">
                <span class="form-input-icon">
                  <i class="ph ph-lock"></i>
                </span>
                <input class="form-input" type="password" id="confirmar-senha" name="confirmar-senha" placeholder="••••••••" required />
                <button type="button" class="form-toggle-visibility" data-target="confirmar-senha" aria-label="Mostrar ou ocultar senha">
                  <i class="ph ph-eye"></i>
                </button>
              </div>
              <p class="form-error" id="erro-confirmar-senha" role="alert" hidden></p>
            </div>
          </div>

          <!-- Gênero -->
          <div class="form-group">
            <label class="form-label">Gênero</label>
            <div class="segmented" id="genero" role="radiogroup" aria-label="Gênero">
              <div class="segmented__option" role="radio" aria-checked="false" tabindex="0" data-value="masculino">Masculino</div>
              <div class="segmented__option" role="radio" aria-checked="false" tabindex="0" data-value="feminino">Feminino</div>
              <div class="segmented__option" role="radio" aria-checked="false" tabindex="0" data-value="outro">Outro</div>
            </div>
            <p class="form-error" id="erro-genero" role="alert" hidden></p>
          </div>

          <!-- Telefone -->
          <div class="form-group">
            <label class="form-label" for="telefone">Telefone</label>
            <div class="form-input-wrapper">
              <span class="form-input-icon">
                <i class="ph ph-phone"></i>
              </span>
              <input class="form-input" type="text" id="telefone" name="telefone" placeholder="(00) 00000-0000" inputmode="numeric" required />
            </div>
            <p class="form-error" id="erro-telefone" role="alert" hidden></p>
          </div>

          <!-- Termos -->
          <div class="form-terms">
            <input type="checkbox" id="terms" name="terms" />
            <label for="terms">
              Li e aceito os <a href="/usuario/termos.html">termos de uso</a> e a <a href="/usuario/privacidade.html">política de privacidade</a>.
            </label>
          </div>
          <p class="form-error" id="erro-terms" role="alert" hidden></p>

          <!-- Botão -->
          <button type="submit" class="btn btn-primary">
            Criar conta
            <i class="ph ph-arrow-right"></i>
          </button>
        </form>

        <p class="auth-card__footer">
          Já tem uma conta? <a href="login.html">Entrar agora</a>
        </p>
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
  <script src="@assetv('js/usuario/cadastro.js')"></script>
</body>
</html>
