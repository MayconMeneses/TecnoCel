// D-90: telas de entrada e abertura depois de entrar. Sem nada inline (CSP).
// 1) Ao enviar o formulario de uma tela de entrada, o cartao se fecha e a tela escurece (so visual; o envio segue na hora).
const cartao = document.querySelector('.tela-entrada .conteudo');
cartao?.querySelector('form')?.addEventListener('submit', () => {
    cartao.classList.add('fechando');
    document.body.classList.add('saindo');
});
// Voltar pelo navegador pode trazer a pagina guardada ainda escura: limpa o estado.
window.addEventListener('pageshow', (evento) => {
    if (evento.persisted) {
        cartao?.classList.remove('fechando');
        document.body.classList.remove('saindo');
    }
});

// 2) A abertura some sozinha pelo CSS; um toque, clique ou tecla pula para o sistema.
const abertura = document.querySelector('[data-abertura]');
if (abertura) {
    const pular = () => abertura.classList.add('pulada');
    // Espera a logo carregar (rede lenta do celular), no maximo 3 s; sem isso a abertura passava so com o fundo.
    const marca = abertura.querySelector('.abertura-marca');
    if (marca && !marca.complete) {
        abertura.classList.add('esperando');
        const seguir = () => abertura.classList.remove('esperando');
        marca.addEventListener('load', seguir, { once: true });
        marca.addEventListener('error', seguir, { once: true });
        setTimeout(seguir, 3000);
    }
    abertura.addEventListener('click', pular);
    document.addEventListener('keydown', pular, { once: true });
    abertura.addEventListener('animationend', (evento) => {
        if (evento.target === abertura) abertura.remove();
    });
}
