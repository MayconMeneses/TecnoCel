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
    abertura.addEventListener('click', pular);
    document.addEventListener('keydown', pular, { once: true });
    abertura.addEventListener('animationend', (evento) => {
        if (evento.target === abertura) abertura.remove();
    });
}
