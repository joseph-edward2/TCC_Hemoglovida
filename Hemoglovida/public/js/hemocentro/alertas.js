/* =============================================
   Hemoglovida - Alertas e Campanhas
   Comportamentos interativos (JS puro)
   ============================================= */

// --- Seleção de chips de tipo sanguíneo ---
document.querySelectorAll('.chips').forEach(function(container) {
  container.addEventListener('click', function(e) {
    var chip = e.target.closest('.chip');
    if (!chip) return;
    chip.classList.toggle('chip--active');
  });
});

// --- Busca na tabela de alertas ---
var inputBusca = document.getElementById('buscaAlerta');
if (inputBusca) {
  inputBusca.addEventListener('input', function() {
    var termo = this.value.toLowerCase();
    var linhas = document.querySelectorAll('#alertsBody tr');
    linhas.forEach(function(linha) {
      var texto = linha.textContent.toLowerCase();
      linha.style.display = texto.indexOf(termo) !== -1 ? '' : 'none';
    });
  });
}

// --- Formulário de Alerta ---
var formAlerta = document.getElementById('formAlerta');
if (formAlerta) {
  formAlerta.addEventListener('submit', function(e) {
    e.preventDefault();

    if (formAlerta.dataset.url) {
      window.location.assign(formAlerta.dataset.url);
    }
  });
}

var btnRascunho = document.getElementById('btnSalvarRascunhoAlerta');
if (btnRascunho) {
  btnRascunho.addEventListener('click', function() {
    if (btnRascunho.dataset.url) {
      window.location.assign(btnRascunho.dataset.url);
    }
  });
}


var formCampanha = document.getElementById('formCampanha');
if (formCampanha) {
  formCampanha.addEventListener('submit', function(e) {
    e.preventDefault();

    if (formCampanha.dataset.url) {
      window.location.assign(formCampanha.dataset.url);
    }
  });
}

function getChipsAtivos(containerId) {
  var chips = document.querySelectorAll('#' + containerId + ' .chip--active');
  return Array.from(chips).map(function(c) { return c.textContent.trim(); });
}
