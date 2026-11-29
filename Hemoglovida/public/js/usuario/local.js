const listaHemocentros = document.getElementById('listCol');
const campoBusca = document.getElementById('searchInput');
const mapa = L.map('map', { scrollWheelZoom: false }).setView([-23.5505, -46.6333], 10);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
}).addTo(mapa);

let hemocentros = [];
let hemocentroSelecionado = null;

function escaparHtml(valor) {
    const elemento = document.createElement('div');

    elemento.textContent = valor ?? '';

    return elemento.innerHTML;
}

function filtrarHemocentros() {
    const termo = campoBusca.value.trim().toLocaleLowerCase('pt-BR');

    return hemocentros.filter((hemocentro) => {
        const dadosDoHemocentro = [hemocentro.nome, hemocentro.endereco, hemocentro.cnes]
            .filter(Boolean)
            .join(' ')
            .toLocaleLowerCase('pt-BR');

        return dadosDoHemocentro.includes(termo);
    });
}

function renderizarHemocentros() {
    const hemocentrosFiltrados = filtrarHemocentros();

    if (hemocentrosFiltrados.length === 0) {
        listaHemocentros.innerHTML = `
            <div class="no-results">
                <strong>Nenhum hemocentro encontrado.</strong>
                <span>Tente outro termo de busca.</span>
            </div>
        `;

        return;
    }

    listaHemocentros.innerHTML = hemocentrosFiltrados.map((hemocentro) => {
        const endereco = hemocentro.endereco || 'Endereço não informado';

        return `
            <article class="hc-card" data-id="${hemocentro.id}">
                <div class="hc-head">
                    <div class="hc-pin"><i class="ph ph-map-pin"></i></div>
                    <div class="hc-info">
                        <h3>${escaparHtml(hemocentro.nome)}</h3>
                        <p>${escaparHtml(endereco)}</p>
                    </div>
                </div>
                <button class="agendar-btn ${hemocentroSelecionado === hemocentro.id ? 'selected' : ''}" data-cnes="${escaparHtml(hemocentro.cnes)}" type="button">Agendar</button>
            </article>
        `;
    }).join('');
}

function mostrarAviso(mensagem) {
    const aviso = document.getElementById('toast');

    aviso.textContent = mensagem;
    aviso.classList.add('show');

    setTimeout(() => aviso.classList.remove('show'), 2800);
}

listaHemocentros.addEventListener('click', (evento) => {
    const botaoAgendar = evento.target.closest('.agendar-btn');

    if (botaoAgendar) {
        const cnes = botaoAgendar.dataset.cnes;

        window.location.href = `agendamentos.html?cnes=${encodeURIComponent(cnes)}`;

        return;
    }

    const cartao = evento.target.closest('.center-card');

    if (cartao) {
        hemocentroSelecionado = Number(cartao.dataset.id);
        renderizarHemocentros();
    }
});

campoBusca.addEventListener('input', renderizarHemocentros);

async function carregarHemocentros() {
    try {
        const resposta = await globalThis.ApiDoador.request('hemocentros');

        hemocentros = resposta.data;
        renderizarHemocentros();
    } catch (erro) {
        listaHemocentros.innerHTML = `
            <div class="no-results">
                <strong>Não foi possível carregar os hemocentros.</strong>
                <span>Atualize a página e tente novamente.</span>
            </div>
        `;
        mostrarAviso('Não foi possível consultar os hemocentros cadastrados.');
    }
}

carregarHemocentros();
