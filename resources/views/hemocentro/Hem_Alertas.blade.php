<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hemoglovida | Alertas e Campanhas</title>
  <link rel="stylesheet" href="{{ asset('css/hemocentro/alertas.css') }}">
  <link rel="stylesheet" href="{{ asset('css/hemocentro/style.css') }}">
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
      <a href="Hem_Tela_Inicial.html" >Visão Geral</a>
      <a href="Hem_Atendimento.html">Atendimento</a>
      <a href="Hem_Estoque.html">Estoque</a>
      <a href="Hem_Agendamento.html">Agendamentos</a>
      <a href="Hem_Pedidos.html">Pedidos</a>
      <a href="Hem_Alertas.html" class="active">Alertas</a>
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

  <!-- Conteúdo principal -->
  <main class="dashboard">

    <!-- Cabeçalho da página -->
    <div class="page-header">
      <h1 class="page-title">Alertas e Campanhas</h1>
    </div>

    <!-- KPIs -->
    <div class="kpi-row">
      <div class="kpi-card">
        <div class="kpi-content">
          <span class="kpi-label">Alertas Ativos</span>
          <span class="kpi-value">03</span>
        </div>
        <div class="kpi-icon-circle">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#a10023" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-content">
          <span class="kpi-label kpi-label--brand">Doadores Alcançados</span>
          <span class="kpi-value">12.450</span>
        </div>
        <div class="kpi-icon-circle">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#a10023" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-content">
          <span class="kpi-label">Taxa Média de Resposta</span>
          <span class="kpi-value">8.2%</span>
        </div>
        <div class="kpi-icon-circle">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#a10023" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        </div>
      </div>
    </div>

    <!-- Bloco principal: Alertas Publicados + Criar Novo Alerta -->
    <div class="two-columns">

      <!-- Alertas Publicados -->
      <div class="card card--alerts">
        <div class="card-header">
          <h2 class="card-title">Alertas Publicados</h2>
          <div class="search-box">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6B6B70" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="buscaAlerta" placeholder="Buscar alerta..." class="search-input">
          </div>
        </div>
        <table class="alerts-table">
          <thead>
            <tr>
              <th>TÍTULO</th>
              <th>TIPO SANGUÍNEO</th>
              <th>URGÊNCIA</th>
              <th>STATUS</th>
              <th>AÇÕES</th>
            </tr>
          </thead>
          <tbody id="alertsBody">
            <tr>
              <td>
                <div class="alert-title">O- Crítico no Hospital Central</div>
                <div class="alert-dates">Início: 01/08 &bull; Exp: 15/08</div>
              </td>
              <td><span class="badge badge--red">O-</span></td>
              <td><span class="badge badge--red">CRÍTICA</span></td>
              <td><span class="status status--active">● Ativo</span></td>
              <td class="actions">
                <button class="action-btn" title="Editar">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <button class="action-btn" title="Pausar">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                </button>
                <button class="action-btn" title="Excluir">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
              </td>
            </tr>
            <tr>
              <td>
                <div class="alert-title">Manutenção de Estoque Geral</div>
                <div class="alert-dates">Início: 10/08 &bull; Exp: 30/09</div>
              </td>
              <td><span class="badge badge--gray">Todos</span></td>
              <td><span class="badge badge--gray">BAIXA</span></td>
              <td><span class="status status--draft">● Rascunho</span></td>
              <td class="actions">
                <button class="action-btn" title="Editar">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                <button class="action-btn" title="Publicar">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                </button>
                <button class="action-btn" title="Excluir">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Criar Novo Alerta -->
      <div class="card card--form">
        <div class="card-header">
          <h2 class="card-title">Criar Novo Alerta</h2>
          <button class="close-btn" title="Fechar">&times;</button>
        </div>
        <form id="formAlerta" data-url="{{ route('gestao.hemocentro.alertas') }}">
          <div class="form-group">
            <label class="form-label">Título do Alerta</label>
            <input type="text" class="form-input" placeholder="Ex: Urgência em Hospital X">
          </div>

          <div class="form-group">
            <label class="form-label">Tipos Sanguíneos Alvo</label>
            <div class="chips" id="chipsAlerta">
              <button type="button" class="chip">O-</button>
              <button type="button" class="chip">O+</button>
              <button type="button" class="chip">A-</button>
              <button type="button" class="chip chip--active">A+</button>
              <button type="button" class="chip">B-</button>
              <button type="button" class="chip">B+</button>
              <button type="button" class="chip">AB-</button>
              <button type="button" class="chip">AB+</button>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Nível de Urgência</label>
            <select class="form-select">
              <option>Baixa</option>
              <option>Média</option>
              <option>Alta</option>
              <option>Crítica</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Mensagem do Alerta</label>
            <textarea class="form-textarea" rows="4" placeholder="Escreva aqui os detalhes..."></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Público-Alvo</label>
            <select class="form-select">
              <option>Todos os doadores</option>
              <option>Doadores O-</option>
              <option>Doadores frequentes</option>
              <option>Novos doadores</option>
            </select>
          </div>

          <div class="form-row">
            <div class="form-group form-group--half">
              <label class="form-label">Início</label>
              <input type="date" class="form-input" placeholder="dd/mm/aaaa">
            </div>
            <div class="form-group form-group--half">
              <label class="form-label">Expiração</label>
              <input type="date" class="form-input" placeholder="dd/mm/aaaa">
            </div>
          </div>

          <button type="submit" class="btn-primary btn--full">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            Publicar Alerta
          </button>
          <button type="button" class="btn-outline btn--full btn--mt" id="btnSalvarRascunhoAlerta" data-url="{{ route('gestao.hemocentro.alertas') }}">
            Salvar como rascunho
          </button>
        </form>
      </div>
    </div>

    <!-- Seção Campanhas -->
    <section class="section-campaigns">
      <h2 class="section-title">Campanhas</h2>
      <div class="card card--campaign-form">
        <div class="card-header">
          <div>
            <h2 class="card-title">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#a10023" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
              Criar Nova Campanha
            </h2>
            <p class="card-subtitle">Crie campanhas de doação para alcançar doadores de tipos sanguíneos específicos.</p>
          </div>
        </div>
        <form id="formCampanha" data-url="{{ route('gestao.hemocentro.alertas') }}#form-campanha">
          <div class="campaign-columns">
            <!-- Coluna esquerda -->
            <div class="campaign-col">
              <div class="form-group">
                <label class="form-label">Título da Campanha</label>
                <input type="text" class="form-input" placeholder="Ex: Campanha de Doação de Verão">
              </div>
              <div class="form-group">
                <label class="form-label">Mensagem da Campanha</label>
                <textarea class="form-textarea" rows="4" placeholder="Descreva o objetivo da campanha..."></textarea>
              </div>
              <div class="form-group">
                <label class="form-label">Tipos Sanguíneos Alvo</label>
                <div class="chips" id="chipsCampanha">
                  <button type="button" class="chip">O-</button>
                  <button type="button" class="chip">O+</button>
                  <button type="button" class="chip chip--active">A-</button>
                  <button type="button" class="chip chip--active">A+</button>
                  <button type="button" class="chip">B-</button>
                  <button type="button" class="chip">B+</button>
                  <button type="button" class="chip">AB-</button>
                  <button type="button" class="chip">AB+</button>
                </div>
              </div>
            </div>
            <!-- Coluna direita -->
            <div class="campaign-col">
              <div class="form-group">
                <label class="form-label">Nível de Urgência</label>
                <select class="form-select">
                  <option>Baixa</option>
                  <option>Média</option>
                  <option>Alta</option>
                  <option>Crítica</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Público Alvo</label>
                <select class="form-select">
                  <option>Todos os doadores</option>
                  <option>Doadores frequentes</option>
                  <option>Novos doadores</option>
                </select>
              </div>
              <div class="form-row">
                <div class="form-group form-group--half">
                  <label class="form-label">Início</label>
                  <input type="date" class="form-input">
                </div>
                <div class="form-group form-group--half">
                  <label class="form-label">Expiração</label>
                  <input type="date" class="form-input">
                </div>
              </div>
              <div class="highlight-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#a10023" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span><strong>Alcance Estimado:</strong> ~1.200 doadores receberão essa campanha</span>
              </div>
            </div>
          </div>
          <div class="form-actions-row">
            <button type="button" class="btn-outline">Salvar Rascunho</button>
            <button type="submit" class="btn-primary">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
              Publicar Campanha
            </button>
          </div>
        </form>
      </div>
    </section>

    <!-- Vitrine de Campanhas -->
    <div class="campaign-cards">
      <div class="campaign-card">
        <img src="{{ asset('assets/campanhadoacao.jpeg') }}" alt="Campanha de Doação" class="campaign-card-img">
        <div class="campaign-card-body">
          <span class="campaign-tag">LONGA DURAÇÃO</span>
          <h3 class="campaign-card-title">Campanha de Doação</h3>
          <p class="campaign-card-desc">Campanha permanente voltada para doadores de todos os tipos sanguíneos, com foco em manutenção do estoque durante o período de férias.</p>
          <div class="progress-section">
            <div class="progress-header">
              <span class="progress-label">Progresso da Meta</span>
              <span class="progress-pct">67%</span>
            </div>
            <div class="progress-bar">
              <div class="progress-fill" style="width: 67%"></div>
            </div>
          </div>
          <div class="campaign-card-footer">
            <span class="campaign-deadline">Até 31 de Agosto</span>
            <a href="#" class="link-edit">Editar Campanha</a>
          </div>
        </div>
      </div>

      <div class="campaign-card">
        <img src="{{ asset('assets/bolsasangue.jpg') }}" alt="Semana do Doador" class="campaign-card-img">
        <div class="campaign-card-body">
          <span class="campaign-tag">INSTITUCIONAL</span>
          <h3 class="campaign-card-title">Semana do Doador</h3>
          <p class="campaign-card-desc">Evento anual que celebra os doadores e promove a conscientização sobre a importância da doação de sangue.</p>
          <div class="progress-section">
            <div class="progress-header">
              <span class="progress-label">Progresso da Meta</span>
              <span class="progress-pct">42%</span>
            </div>
            <div class="progress-bar">
              <div class="progress-fill" style="width: 42%"></div>
            </div>
          </div>
          <div class="campaign-card-footer">
            <span class="campaign-deadline">Até 15 de Setembro</span>
            <a href="#" class="link-edit">Editar Campanha</a>
          </div>
        </div>
      </div>
    </div>

  </main>

  <script src="{{ asset('js/hemocentro/alertas.js') }}"></script>
</body>
</html>
