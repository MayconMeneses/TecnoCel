// D-99: botao "Copiar link". Sem permissao da area de transferencia, seleciona o texto para a pessoa copiar.
document.addEventListener('click', async (evento) => {
    const botao = evento.target.closest?.('button[data-copiar]');
    const campo = botao && document.getElementById(botao.dataset.copiar);
    if (!campo) return;
    const aviso = botao.closest('section')?.querySelector('[data-copiar-aviso]');
    let texto = 'Link copiado.';
    try {
        await navigator.clipboard.writeText(campo.value);
    } catch {
        campo.focus();
        campo.select();
        texto = 'O endereço está selecionado: use a opção copiar do aparelho.';
    }
    if (aviso) aviso.textContent = texto;
});
