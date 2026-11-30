<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Hemoglovida — Seu sangue salva vidas</title>

  <!-- Inter local -->
  <link rel="stylesheet" href="@assetv('assets/vendor/css/inter.css')" />

  <!-- Phosphor Icons -->
  <link rel="stylesheet" href="@assetv('assets/vendor/css/phosphor.css')" />

  <!-- Leaflet.js -->
  <link rel="stylesheet" href="@assetv('assets/vendor/leaflet/leaflet.css')" />

  <link rel="stylesheet" href="@assetv('css/usuario/variables.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/base.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/components.css')" />
  <link rel="stylesheet" href="@assetv('css/usuario/home.css')" />
</head>
<body>

  <!-- O navbar é injetado aqui via JS (js/usuario/components.js) -->
  <div id="navbar-placeholder" data-variant="public"></div>

  <main>

    <!-- ===================== HERO ===================== -->
    <section class="hero">
      <div class="hero__bg">
        <img src="@assetv('assets/auth-banner.jpg')" alt="Profissional realizando uma doação de sangue" />
      </div>
      <div class="hero__overlay"></div>

      <div class="container">
        <div class="hero__content">
          <h1 class="hero__title">
            Seu <span>sangue</span><br />
            salva <span>vidas</span>
          </h1>
          <p class="hero__text">
            Uma única doação pode salvar até quatro vidas. Milhares de pessoas
            dependem deste gesto hoje. Seja o herói de alguém.
          </p>
          <div class="hero__actions">
            <a href="{{ route('usuario.cadastro') }}" class="btn btn-primary">
              <i class="ph-fill ph-heart"></i>
              Quero Doar
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== ESTOQUE ===================== -->
    <section class="stock" id="estoque">
      <div class="container">
        <div class="stock__header">
          <div>
            <h2 class="stock__title">Estoque atualizado semanalmente</h2>
            <p class="stock__subtitle">Hemocentro: Hospital Geral</p>
          </div>
          <span class="stock__badge">
            <span class="stock__badge-dot"></span>
            Atualizado agora
          </span>
        </div>

        <div class="stock__grid">
          <!-- Cada card já vem com data-percent, usado pelo JS pra
               preencher a gota e pra animar a entrada -->
          <article class="stock-card" data-percent="35">
            <div class="stock-card__icon">
              <div class="stock-card__icon-bg"></div>
              <div class="stock-card__icon-fill"></div>
            </div>
            <p class="stock-card__type">O-</p>
            <span class="stock-card__status">crítico</span>
            <p class="stock-card__percent">35%</p>
          </article>

          <article class="stock-card" data-percent="75">
            <div class="stock-card__icon">
              <div class="stock-card__icon-bg"></div>
              <div class="stock-card__icon-fill"></div>
            </div>
            <p class="stock-card__type">A+</p>
            <span class="stock-card__status">estável</span>
            <p class="stock-card__percent">75%</p>
          </article>

          <article class="stock-card" data-percent="65">
            <div class="stock-card__icon">
              <div class="stock-card__icon-bg"></div>
              <div class="stock-card__icon-fill"></div>
            </div>
            <p class="stock-card__type">AB+</p>
            <span class="stock-card__status">estável</span>
            <p class="stock-card__percent">65%</p>
          </article>

          <article class="stock-card" data-percent="35">
            <div class="stock-card__icon">
              <div class="stock-card__icon-bg"></div>
              <div class="stock-card__icon-fill"></div>
            </div>
            <p class="stock-card__type">B-</p>
            <span class="stock-card__status">crítico</span>
            <p class="stock-card__percent">35%</p>
          </article>

          <article class="stock-card" data-percent="85">
            <div class="stock-card__icon">
              <div class="stock-card__icon-bg"></div>
              <div class="stock-card__icon-fill"></div>
            </div>
            <p class="stock-card__type">O+</p>
            <span class="stock-card__status">estável</span>
            <p class="stock-card__percent">85%</p>
          </article>
        </div>
      </div>
    </section>

    <!-- ===================== HEMOCENTROS DISPONÍVEIS ===================== -->
    <section class="centers">
      <div class="container">
        <h2 class="section-title">Hemocentros Disponíveis</h2>

        <div class="centers__grid">
          <div class="centers__list">
            <div class="center-item">
              <div class="center-item__left">
                <span class="center-item__icon">
                  <i class="ph-fill ph-map-pin"></i>
                </span>
                <div>
                  <p class="center-item__name">Hemocentro Central - São Paulo</p>
                  <p class="center-item__address">Av. Enéas de Carvalho Aguiar, 155</p>
                  <p class="center-item__distance">2.4 km</p>
                </div>
              </div>
              <div class="center-item__right">
                <p class="center-item__status center-item__status--open">Aberto</p>
                <p class="center-item__hours">Fecha às 18:00</p>
              </div>
            </div>

            <div class="center-item center-item--active">
              <div class="center-item__left">
                <span class="center-item__icon">
                  <i class="ph-fill ph-map-pin"></i>
                </span>
                <div>
                  <p class="center-item__name">Banco de Sangue Paulista</p>
                  <p class="center-item__address">R. Dr. Dante Pazzanese, 500</p>
                  <p class="center-item__distance">5.1 km</p>
                </div>
              </div>
              <div class="center-item__right">
                <p class="center-item__status center-item__status--open">Aberto</p>
                <p class="center-item__hours">Fecha às 19:30</p>
              </div>
            </div>

            <div class="center-item">
              <div class="center-item__left">
                <span class="center-item__icon">
                  <i class="ph-fill ph-map-pin"></i>
                </span>
                <div>
                  <p class="center-item__name">Hemocentro São Lucas - Guarulhos</p>
                  <p class="center-item__address">Rua Dr. Ovídio Pires de Campos, 225</p>
                  <p class="center-item__distance">6.8 km</p>
                </div>
              </div>
              <div class="center-item__right">
                <p class="center-item__status center-item__status--closed">Fechado</p>
                <p class="center-item__hours">Abre amanhã às 07:00</p>
              </div>
            </div>
          </div>

          <div class="centers__map">
            <div id="map"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== CARROSSEL "VOC? SABIA" ===================== -->
    <section class="info-banner">
      <div class="info-carousel">
        <div class="info-carousel__decoration"></div>
        <h2 class="info-carousel__title">Você sabia</h2>

        <div class="info-carousel__viewport">
          <div class="info-carousel__track">

            <div class="info-card">
              <span class="info-card__icon">
                <i class="ph-fill ph-drop"></i>
              </span>
              <h3 class="info-card__title">Uma doação, várias vidas</h3>
              <p class="info-card__text">
                Uma única bolsa de sangue pode ser separada em diferentes
                componentes (hemácias, plaquetas e plasma) e ajudar até
                quatro pessoas diferentes.
              </p>
            </div>

            <div class="info-card">
              <span class="info-card__icon">
                <i class="ph-fill ph-identification-card"></i>
              </span>
              <h3 class="info-card__title">Quem pode doar</h3>
              <p class="info-card__text">
                ? preciso ter entre 16 e 69 anos (menores de 18 precisam de
                consentimento do responsável), pesar no mínimo 50 kg, estar
                bem alimentado e ter dormido pelo menos 6 horas nas últimas
                24 horas.
              </p>
            </div>

            <div class="info-card">
              <span class="info-card__icon">
                <i class="ph-fill ph-clock"></i>
              </span>
              <h3 class="info-card__title">É rápido e seguro</h3>
              <p class="info-card__text">
                A coleta retira cerca de 450 ml de sangue e leva poucos
                minutos. Todo o material usado é descartável e o corpo repõe
                o volume doado em até 24 horas.
              </p>
            </div>

            <div class="info-card">
              <span class="info-card__icon">
                <i class="ph-fill ph-clock-counter-clockwise"></i>
              </span>
              <h3 class="info-card__title">Com que frequência posso doar</h3>
              <p class="info-card__text">
                Homens podem doar até 4 vezes por ano, com intervalo mínimo
                de 2 meses entre doações. Mulheres podem doar até 3 vezes
                por ano, com intervalo mínimo de 3 meses.
              </p>
            </div>

            <div class="info-card">
              <span class="info-card__icon">
                <i class="ph-fill ph-heartbeat"></i>
              </span>
              <h3 class="info-card__title">Depois de doar</h3>
              <p class="info-card__text">
                Recomenda-se fazer um lanche, manter o curativo por pelo
                menos 4 horas e evitar esforço físico intenso ou dirigir
                veículos pesados nas 12 horas seguintes à doação.
              </p>
            </div>

            <div class="info-card">
              <span class="info-card__icon">
                <i class="ph-fill ph-seal-check"></i>
              </span>
              <h3 class="info-card__title">Novas regras ampliam quem pode doar</h3>
              <p class="info-card__text">
                Desde 2026, novas diretrizes do Ministério da Saúde reduziram
                prazos de espera para tatuagens e outros procedimentos, além
                de permitirem que doadores com mais de 70 anos continuem
                doando, se já tiverem histórico de doações regulares.
              </p>
            </div>

          </div>
        </div>

        <div class="info-carousel__controls">
          <button class="info-carousel__arrow" data-carousel-btn="prev" aria-label="Card anterior">
            <i class="ph ph-caret-left"></i>
          </button>
          <div class="info-carousel__dots"></div>
          <button class="info-carousel__arrow" data-carousel-btn="next" aria-label="Próximo card">
            <i class="ph ph-caret-right"></i>
          </button>
        </div>
      </div>
    </section>

  </main>

  <!-- O footer é injetado aqui via JS (js/usuario/components.js) -->
  <div id="footer-placeholder"></div>

  <script src="@assetv('assets/vendor/leaflet/leaflet.js')"></script>
  <script src="@assetv('js/usuario/components.js')"></script>
  <script src="@assetv('js/usuario/layout-doador.js')"></script>
  <script src="@assetv('js/usuario/carousel.js')"></script>
  <script src="@assetv('js/usuario/home.js')"></script>
</body>
</html>

