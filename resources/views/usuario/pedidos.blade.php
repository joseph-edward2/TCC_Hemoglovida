<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Pedidos de Doação</title>

  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/pedidos.css')" />
</head>
<body>

  <!-- Navbar na variante "app", com "Pedidos" marcado como link ativo -->
  <div id="navbar-placeholder" data-variant="app" data-active="pedidos"></div>

  <main class="page-main pedidos-main">
    <div class="container">
      <p class="form-error" id="erro-form" role="alert" hidden></p>

      <!-- ===================== CABEÇALHO ===================== -->
      <div class="pedidos-header">
        <div>
          <h1 class="section-title">Pedidos de Doação</h1>
          <p class="section-subtitle">
            Encontre pessoas e instituições que precisam de ajuda urgente.
            Sua doação pode salvar até quatro vidas hoje.
          </p>
        </div>

        <div class="pedidos-header__filters">
          <div class="pedidos-header__filter">
            <label for="localizacao">Localização</label>
            <select id="localizacao" class="location-select" aria-label="Filtrar por localização">
              <option value="">Todas as localizações</option>
              @foreach (config('hemoglovida.cidades', []) as $cidade => $dados)
                <option value="{{ $cidade }}">{{ $cidade }}</option>
              @endforeach
            </select>
          </div>

          <div class="pedidos-header__filter">
            <label for="bloodFilter">Tipo sanguíneo</label>
            <select id="bloodFilter" class="location-select" aria-label="Filtrar por tipo sanguíneo">
              <option value="">Todos os tipos</option>
              @foreach (config('hemoglovida.tipos_sanguineos', []) as $tipoSanguineo)
                <option value="{{ $tipoSanguineo }}">{{ $tipoSanguineo }}</option>
              @endforeach
            </select>
          </div>

          <div class="pedidos-header__filter">
            <label for="distanceFilter">Distância</label>
            <select id="distanceFilter" class="location-select" aria-label="Filtrar por distância">
              <option value="">Sem limite de distância</option>
              @foreach ([10, 25, 50, 100] as $raioKm)
                <option value="{{ $raioKm }}">Até {{ $raioKm }} km</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      <!-- ===================== ESTATÍSTICAS ===================== -->
      <div class="pedidos-stats">
        <div class="stat-card">
          <span class="stat-card__icon">
            <i class="ph ph-drop"></i>
          </span>
          <div>
            <p class="stat-card__label">Total Pedidos</p>
            <p class="stat-card__value" id="pedidos-total">—</p>
          </div>
        </div>
        <div class="stat-card">
          <span class="stat-card__icon">
            <i class="ph ph-warning"></i>
          </span>
          <div>
            <p class="stat-card__label">Críticos</p>
            <p class="stat-card__value" id="pedidos-criticos">—</p>
          </div>
        </div>
      </div>

      <!-- ===================== GRID DE PEDIDOS ===================== -->
      <div class="pedidos-grid" id="pedidos-grid"></div>
      <p class="pedidos-vazio" id="pedidos-vazio" hidden>Nenhum pedido de doação no momento.</p>

      <!-- ===================== CARREGAR MAIS ===================== -->
      <div class="pedidos-load-more">
        <button type="button" id="load-more">
          <i class="ph ph-plus"></i>
          Carregar mais pedidos
        </button>
      </div>

    </div>
  </main>

  <div id="footer-placeholder"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/ui.js')"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/pedidos.js')"></script>
</body>
</html>
