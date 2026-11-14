// Menu recolhido no celular (REQ-015). Sem dependencia: funciona sob a CSP (sem eval, sem inline).
document.documentElement.classList.add('js');

const botao = document.querySelector('[data-menu-toggle]');
const menu = document.getElementById('menu-principal');

if (botao && menu) {
    const alternar = (abrir) => {
        menu.toggleAttribute('data-aberto', abrir);
        botao.setAttribute('aria-expanded', String(abrir));
    };

    botao.addEventListener('click', () => alternar(!menu.hasAttribute('data-aberto')));
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && menu.hasAttribute('data-aberto')) {
            alternar(false);
            botao.focus();
        }
    });
}
