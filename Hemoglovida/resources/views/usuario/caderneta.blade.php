<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Caderneta de Doação</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/caderneta.css')" />
</head>
<body>

  <!-- Navbar na variante "app", com "Carteirinha" marcado como link ativo -->
  <div id="navbar-placeholder" data-variant="app" data-active="caderneta"></div>

  <main class="page-main caderneta-main">
    <div class="container">
      <p class="form-error" id="erro-form" role="alert" hidden></p>

      <!-- ===================== CABEÇALHO ===================== -->
      <div class="caderneta-header">
        <h1 class="section-title">Caderneta de Doação</h1>
        <p class="-section-subtitle">
          Sua carteirinha oficial do Hemoglovida. Use este QR Code nos hemocentros parceiros.
        </p>
      </div>

      <!-- ===================== CARTEIRINHA ===================== -->
      <div class="id-card-section">
        <div class="id-card">
          <span class="id-card__decoration id-card__decoration--top"></span>
          <span class="id-card__decoration id-card__decoration--bottom"></span>

          <!-- Topo: logo + tipo sanguíneo -->
          <div class="id-card__top">
            <div class="id-card__brand">
              <span class="id-card__logo">
                <i class="ph-fill ph-drop"></i>
              </span>
              <div>
                <p class="id-card__brand-name">Hemoglovida</p>
                <p class="id-card__brand-sub">Caderneta de doador</p>
              </div>
            </div>

            <div class="id-card__blood">
              <div class="id-card__blood-row">
                <i class="ph-fill ph-drop"></i>
                <span class="id-card__blood-type" id="id-tipo">—</span>
              </div>
              <p class="id-card__blood-label">Tipo sanguíneo</p>
            </div>
          </div>

          <!-- Meio: foto + dados do doador -->
          <div class="id-card__middle">
            <img
              class="id-card__avatar"
              id="id-avatar"
              src=""
              alt="Foto do doador"
            />
            <div>
              <p class="id-card__name" id="id-nome">—</p>
              <div class="id-card__info-row">
                <div>
                  <p class="id-card__info-label">Gênero</p>
                  <p class="id-card__info-value" id="id-genero">—</p>
                </div>
                <div>
                  <p class="id-card__info-label">Nascimento</p>
                  <p class="id-card__info-value" id="id-nascimento">—</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Base: estatísticas + QR Code -->
          <div class="id-card__bottom">
            <div class="id-card__stats">
              <div class="id-card__stat">
                <p class="id-card__stat-value" id="id-doacoes">—</p>
                <p class="id-card__stat-label">Doações</p>
              </div>
              <span class="id-card__stats-divider"></span>
              <div class="id-card__stat">
                <p class="id-card__stat-value" id="id-dias">—</p>
                <p class="id-card__stat-label">Dias desde a última</p>
              </div>
            </div>

            <div class="id-card__qr">
              <canvas id="qr-canvas" role="img" aria-label="QR Code da carteirinha de doador"></canvas>
              <p class="id-card__qr-hint" id="id-qr">Gerando QR Code…</p>
              <button type="button" class="btn btn-link" id="qr-retry" hidden>Tentar novamente</button>
            </div>
          </div>
        </div>

        <!-- Botões de ação -->
        <div class="id-card-actions">
          <button type="button" class="btn btn-primary" id="btn-pdf">
            <i class="ph ph-download-simple"></i>
            Baixar em PDF
          </button>
          <button type="button" class="btn btn-light" id="btn-share">
            <i class="ph ph-share-network"></i>
            Compartilhar
          </button>
        </div>
      </div>

      <section class="caderneta-history">
        <h2 class="section-title">Histórico de doações</h2>
        <ul class="caderneta-history__list" id="caderneta-lista"></ul>
      </section>

    </div>
  </main>

  <div id="footer-placeholder"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/ui.js')"></script>
  <script src="@assetv('js/usuario/vendor/qrcode.min.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/caderneta.js')"></script>
</body>
</html>
