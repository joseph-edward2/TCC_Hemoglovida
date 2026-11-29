<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Hemoglovida — Encontrar Hemocentro</title>

  <link rel="stylesheet" href="{{ asset('assets/vendor/css/inter.css') }}" />

  <!-- Mapa: Leaflet + OpenStreetMap (mesmo usado na Home) -->
  <link rel="stylesheet" href="{{ asset('assets/vendor/leaflet/leaflet.css') }}" />

  <!-- Ícones: biblioteca Phosphor (única fonte de ícones usada no projeto) -->
  <link rel="stylesheet" href="{{ asset('assets/vendor/css/phosphor.css') }}" />

  <link rel="stylesheet" href="{{ asset('css/usuario/variables.css') }}" />
  <link rel="stylesheet" href="{{ asset('css/usuario/base.css') }}" />
  <link rel="stylesheet" href="{{ asset('css/usuario/components.css') }}" />
  <link rel="stylesheet" href="{{ asset('css/usuario/local.css') }}" />
</head>
<body>

  <!-- Navbar na variante "app", com "Agendamentos" ativo (essa tela faz
       parte do mesmo fluxo de escolher onde agendar a doação) -->
  <div id="navbar-placeholder" data-variant="app" data-active="agendamentos"></div>

  <main class="page-main local-main">
    <div class="container">

      <div class="search-bar">
        <div class="search-input">
          <span class="ic"><i class="ph ph-magnifying-glass"></i></span>
          <input type="text" id="searchInput" placeholder="Buscar cidade, bairro ou hemocentro...">
        </div>
      </div>

      <div class="content-grid">
        <div class="list-col" id="listCol"></div>

        <div class="map-col">
          <div class="map-frame" id="mapFrame">
            <div id="map"></div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <div id="footer-placeholder"></div>

  <div class="toast" id="toast"></div>

  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="{{ asset('assets/vendor/leaflet/leaflet.js') }}"></script>
  <script src="@assetv('js/usuario/api.js')"></script>
  <script src="@assetv('js/usuario/local.js')"></script>
</body>
</html>
