<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hemoglovida | Cadastro de Funcionário</title>
  <!-- CSS base (cores, reset, header, footer) — sempre importar ANTES do CSS da página -->
  <link rel="stylesheet" href="{{ asset('css/hospital/base.css') }}">
  <!-- CSS específico desta tela (estilos do card, campos, etc.) -->
  <link rel="stylesheet" href="{{ asset('css/hospital/cadastro-funcionario.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/vendor/css/phosphor.css') }}" />
</head>
<body>

  <!-- ====================================================
       CABEÇALHO
       ====================================================
       Mesmo header simplificado da tela de Login: só logo
       e nome do sistema, sem menu de navegação.
       ==================================================== -->
  <header>
    <div class="header-left">
      <div class="logo">
        <img src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida" class="logo-icon">
        Hemoglovida
      </div>
    </div>
  </header>

  <!-- ====================================================
       CONTEÚDO PRINCIPAL
       ==================================================== -->
  <main class="page">

    <!-- Bloco de identidade (logo grande + nome) -->
    <section class="hero">
      <div class="hero__row">
        <div class="hero__badge">
          <img class="hero__logo" src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida">
        </div>
        <h1 class="hero__name">Hemoglovida</h1>
      </div>
      <h2 class="hero__subtitle">Cadastro de Funcionário</h2>
    </section>

    <!-- ====================================================
         CARTÃO DO FORMULÁRIO
         ====================================================
         Contém todos os campos para cadastrar um funcionário
         do hemocentro. NÃO envia dados pra nenhuma API — é
         apenas o formulário visual (HTML + CSS).
         ==================================================== -->
    <section class="card">
      <h3 class="card__title">Preencha os dados do funcionário</h3>

      <form id="cadastroFuncionarioForm" method="POST" novalidate>

        <!-- CAMPO 1: Nome do Funcionário -->
        <div class="field">
          <label class="field__label" for="nome_funcionario">Nome do Funcionário</label>
          <input
            class="field__input"
            type="text"
            id="nome_funcionario"
            name="nome_funcionario"
            placeholder="Digite o nome completo"
            required>
        </div>

        <!-- CAMPO 2: Senha -->
        <!-- Usa o mesmo padrão da tela de Login: input dentro de .field__wrapper
             com botão de mostrar/ocultar senha posicionado à direita. -->
        <div class="field">
          <label class="field__label" for="senha_funcionario">Senha</label>
          <div class="field__wrapper">
            <input
              class="field__input field__input--password"
              type="password"
              id="senha_funcionario"
              name="senha_funcionario"
              placeholder="••••••••"
              autocomplete="new-password">
            <button type="button" class="field__toggle" id="toggleSenha" aria-label="Mostrar senha">
              <i class="ph ph-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <!-- CAMPO 3: Código de Registro -->
        <!-- É o número que vincula o funcionário ao CNES do estabelecimento.
             O sistema usará esse código pra identificar a qual hemocentro
             ou hospital o funcionário pertence. -->
        <div class="field">
          <label class="field__label" for="codigo_registro_funcionario">Código de Registro</label>
          <input
            class="field__input"
            type="text"
            id="codigo_registro_funcionario"
            name="codigo_registro_funcionario"
            placeholder="Ex: 1234567"
            inputmode="numeric">
          <small class="field__hint">Número que vincula o funcionário ao CNES do estabelecimento</small>
        </div>

        <!-- CAMPO 4: Cargo -->
        <!-- O vínculo ao hospital ou hemocentro vem do código de registro;
             por isso, os cargos não são duplicados por estabelecimento. -->
        <div class="field">
          <label class="field__label" for="tipo_funcionario">Cargo</label>
          <select class="field__select" id="tipo_funcionario" name="tipo_funcionario" required>
            <option value="" disabled selected>Selecione o cargo…</option>
            <option value="Responsavel">Responsável</option>
            <option value="Administrativo">Administrativo</option>
          </select>
          <small class="field__hint">O código de registro define o estabelecimento ao qual o funcionário pertence.</small>
        </div>

        <!-- CAMPO 5: Login do Funcionário (OCULTO)
             Este campo existe no banco de dados mas NÃO aparece
             no formulário. O valor será gerado ou tratado pelo
             sistema back-end (por exemplo, gerado automaticamente
             a partir do nome + código de registro). -->
        <input type="hidden" name="login_funcionario" value="">


        <button type="submit" class="btn">Cadastrar</button>
      </form>

      <!-- Mensagem de feedback (erro ou sucesso) — fica oculta por padrão -->
      <p class="msg" id="msg" hidden></p>
    </section>

  </main>

  <script src="{{ asset('js/hospital/base.js') }}"></script>
  <script src="{{ asset('js/hospital/cadastro-funcionario.js') }}"></script>

 

</body>
</html>
