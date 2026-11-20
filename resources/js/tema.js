// Modo claro e escuro (D-35). Sem escolha salva, segue o sistema; o botao da barra alterna e guarda a escolha no
// cookie "tema" (so "claro" ou "escuro"), que o servidor le para ja entregar a pagina no tema certo. Sem codigo inline
// (CSP, T-12).
const raiz = document.documentElement;
const botao = document.querySelector('[data-tema-alternar]');
const sistemaEscuro = window.matchMedia('(prefers-color-scheme: dark)');

const atual = () => raiz.dataset.tema ?? (sistemaEscuro.matches ? 'escuro' : 'claro');

// O icone (lua no claro, sol no escuro) vem do CSS pelo tema em vigor; aqui so o nome acessivel e o estado.
function rotular() {
    if (!botao) return;
    const escuro = atual() === 'escuro';
    const rotulo = escuro ? 'Ativar modo claro' : 'Ativar modo escuro';
    botao.setAttribute('aria-label', rotulo);
    botao.setAttribute('title', rotulo);
    botao.setAttribute('aria-pressed', String(escuro));
}

if (botao) {
    botao.addEventListener('click', () => {
        const novo = atual() === 'escuro' ? 'claro' : 'escuro';
        raiz.dataset.tema = novo;
        const seguro = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `tema=${novo}; Path=/; Max-Age=31536000; SameSite=Lax${seguro}`;
        rotular();
    });
    sistemaEscuro.addEventListener('change', rotular);
    rotular();
}
