<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Hemoglovida | Atendimento</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!--Importação da biblioteca de ícones "phosphor"-->
  <link rel="stylesheet" href="{{ asset('assets/vendor/css/phosphor.css') }}" />
  <link rel="stylesheet" href="{{ asset('css/hemocentro/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/hemocentro/atendimento.css') }}">

</head>
<body>

<header>
  <!--Título e logo-->
  <div class="header-left">
    <div class="logo">
      <img src="{{ asset('assets/logo.png') }}" alt="Logo Hemoglovida" class="logo-icon">
      Hemoglovida
    </div>

    <!--Links da navbar-->
    <nav>
      <a href="Hem_Tela_Inicial.html">Visão Geral</a>
      <a href="Hem_Atendimento.html" class="active">Atendimento</a>
      <a href="Hem_Estoque.html">Estoque</a>
      <a href="Hem_Agendamento.html">Agendamentos</a>
      <a href="Hem_Pedidos.html">Pedidos</a>
      <a href="Hem_Alertas.html">Alertas</a>
    </nav>
  </div>

  <!--Ícone de usuário-->
    <div class="user">
     <span>Bem-vindo, Dr. Walter White</span>
      <a href="Hem_Usuario.html">
      <div class="avatar">
        <img src="{{ asset('assets/WalterWhite.png') }}" alt="Foto do usuário">
      </div>
      </a>
    </div>
</header>

  <!-- Conteúdo -->
  <main class="dashboard">

    <!--Cabeçalho da página-->
    <div class="page-header">
      <div>
        <h1>Atendimento</h1>
      </div>
    </div>

    <div class="layout">

      <!-- Coluna esquerda -->
      <div class="layout__col">

        <!-- Card: Atendimento em Curso -->
        <section class="card card--atendimento">
          <div class="card__header">
            <h2 class="card__title">Atendimento em Curso</h2>
            <span class="badge-time">09:30</span>
          </div>

          <!-- Bloco do paciente -->
          <div class="paciente">
            <img class="paciente__foto" src="{{ asset('assets/JessePinkman.png') }}" alt="Foto do paciente">
            <div class="paciente__info">
              <p class="paciente__nome">Jesse Pinkman</p>
              <div class="paciente__dados">
                <span>Tipo Sanguíneo: O-</span>
                <span>CPF: 452.*.-01</span>
              </div>
              <span class="tag">Doador Frequente</span>
            </div>
          </div>

          <!-- Stepper de etapas -->
          <div class="stepper">
            <div class="step">
              <span class="step__circle step__circle--current"></span>
              <span class="step__label step__label--current">Agendado</span>
            </div>
            <span class="step__line"></span>
            <div class="step">
              <span class="step__circle"></span>
              <span class="step__label">Presença</span>
            </div>
            <span class="step__line"></span>
            <div class="step">
              <span class="step__circle"></span>
              <span class="step__label">Concluído</span>
            </div>
          </div>

          <!-- Botões de ação -->
          <div class="card__actions">
            <button class="btn btn-primary" id="btnConfirmarChegada">Confirmar presença</button>
            <button class="btn btn-outline" id="btnDoacaoRealizada" disabled>Confirmar doação</button>
            <p class="attendance-feedback" id="attendanceFeedback" role="status" aria-live="polite"></p>
          </div>
        </section>

        <!-- Card: Observações Médicas -->
        <section class="card card--observacoes">
          <div class="card__header">
            <h2 class="card__title">Observações Médicas</h2>
            <a href="#" class="card__link">Ver Histórico Completo</a>
          </div>
          <div class="alerta">
            Última doação há 4 meses. Sem restrições relatadas na triagem digital.
          </div>
        </section>

      </div>

      <!-- Coluna direita -->
      <div class="layout__col">

        <!-- Card: Agendamentos de Hoje -->
        <section class="card card--agenda">
          <h2 class="card__title">Agendamentos de Hoje</h2>
          <ul class="agenda" id="agenda"></ul>
          <div class="paginacao" id="paginacao"></div>
          <a href="#" class="agenda__todos" id="linkTodos"></a>
        </section>

      </div>

    </div>
  </main>

  <script src="{{ asset('js/hemocentro/atendimento.js') }}"></script>
</body>
</html>
