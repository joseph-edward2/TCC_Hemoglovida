<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Painel</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/dashboard.css')" />
</head>
<body>

  <!-- Navbar na variante "app": logo + links de navegação + usuário -->
  <div id="navbar-placeholder" data-variant="app" data-active="inicio"></div>

  <main class="page-main dashboard-main">
    <div class="container">
      <p class="form-error" id="erro-form" role="alert" hidden></p>

      <!-- ===================== CABEÇALHO DE BOAS-VINDAS ===================== -->
      <div class="dash-header">
        <div class="dash-header__avatar" aria-hidden="true">
          <img data-avatar-doador alt="Foto do doador" hidden>
          <i class="ph ph-user" data-avatar-fallback-icon></i>
        </div>
        <p class="dash-header__welcome">Bem vindo, <span id="dash-nome" data-nome-doador>doador</span></p>
      </div>

      <!-- ===================== ALERTA "PODE DOAR NOVAMENTE" ===================== -->
      <div class="dash-alert">
        <i class="ph ph-warning"></i>
        <p id="dash-alerta">Carregando suas informações de doação…</p>
      </div>

      <!-- ===================== GRID DE ESTATÍSTICAS ===================== -->
      <div class="dash-stats">
        <div class="stat-card">
          <p class="stat-card__label">Doações Realizadas</p>
          <p class="stat-card__value" id="dash-total">—</p>
        </div>
        <div class="stat-card">
          <p class="stat-card__label">Vidas Impactadas</p>
          <p class="stat-card__value" id="dash-vidas">—</p>
        </div>
        <div class="stat-card">
          <p class="stat-card__label">Hemocentros Visitados</p>
          <p class="stat-card__value" id="dash-hemocentros">—</p>
        </div>
        <div class="stat-card stat-card--highlight">
          <p class="stat-card__label">Próxima Doação</p>
          <p class="stat-card__value" id="dash-proxima">—</p>
          <i class="ph-fill ph-heart"></i>
        </div>
      </div>

      <!-- ===================== CONTEÚDO PRINCIPAL (2 COLUNAS) ===================== -->
      <div class="dash-grid">

        <!-- ---------- COLUNA ESQUERDA ---------- -->
        <div>
          <section class="dash-section">
            <div class="dash-section__header">
              <h2 class="dash-section__title">Campanhas Próximas</h2>
              <a href="pedidos.html" class="dash-section__link">Ver todas</a>
            </div>

            <div class="campaign-grid" id="campanhas-lista"></div>
          </section>

          <section class="dash-section">
            <div class="dash-section__header">
              <h2 class="dash-section__title">Hemocentros Visitados</h2>
            </div>

            <div class="visited-list" id="visitados-lista"></div>
            <button type="button" class="btn btn-light" id="agendar-btn">Agendar uma doação</button>
          </section>
        </div>

        <!-- ---------- COLUNA DIREITA ---------- -->
        <div>
          <section class="dash-section">
            <div class="alerts-card">
              <p class="alerts-card__title">Alertas Críticos</p>

              <div class="alerts-list" id="alertas-lista"></div>
            </div>
          </section>

          <section class="dash-section">
            <div class="dash-section__header">
              <h2 class="dash-section__title">Doar</h2>
            </div>

            <div class="schedule-card" id="agendamento-card" hidden>
              <div class="schedule-card__status">
                <span class="schedule-card__badge" id="agendamento-status">—</span>
                <span class="schedule-card__protocol" id="agendamento-protocolo"></span>
              </div>

              <p class="schedule-card__title" id="agendamento-hemocentro">—</p>

              <div class="schedule-card__date">
                <i class="ph ph-calendar-blank"></i>
                <span id="agendamento-data">—</span>
              </div>

              <div class="schedule-card__actions">
                <button type="button" class="btn-outline-dark" id="agendamento-cancelar">Cancelar</button>
                <button type="button" class="btn btn-primary" id="agendamento-reagendar">Reagendar</button>
              </div>
            </div>
            <button type="button" class="btn btn-light" id="ver-notificacoes">Ver notificações (<span id="nao-lidas">0</span>)</button>
          </section>
        </div>

      </div>
    </div>
  </main>

  <div id="footer-placeholder"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/ui.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/dashboard.js')"></script>
</body>
</html>

