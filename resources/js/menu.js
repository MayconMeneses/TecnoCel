// D-102: no celular o menu comeca recolhido e abre pelo botao Menu; Esc fecha e devolve o foco ao botao.
const botao = document.querySelector('[data-menu-toggle]');
const menu = document.getElementById('menu-principal');

function mostrar(aberto) {
    botao.setAttribute('aria-expanded', String(aberto));
    menu.toggleAttribute('data-aberto', aberto);
}

if (botao && menu) {
    botao.addEventListener('click', () => mostrar(botao.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape' || botao.getAttribute('aria-expanded') !== 'true') return;
        mostrar(false);
        botao.focus();
    });
}
