// D-93: o icone da impressora manda o PDF do termo direto para a impressao, sem baixar antes.
// Computador: o PDF carrega num quadro escondido e a janela de impressao abre. Celular e tablet: o navegador nao imprime
// PDF de um quadro, entao abre o menu de compartilhar do aparelho, que tem "Imprimir". Se nada disso der, o PDF abre.
const abrir = (url) => window.open(url, '_blank', 'noopener');

function imprimirNoQuadro(url, nome) {
    document.querySelector('iframe[data-impressao]')?.remove();
    const quadro = document.createElement('iframe');
    quadro.className = 'quadro-impressao';
    quadro.title = `Impressão: ${nome}`;
    quadro.dataset.impressao = '';
    quadro.tabIndex = -1;
    quadro.addEventListener('load', () => {
        try {
            quadro.contentWindow.focus();
            quadro.contentWindow.print();
        } catch {
            // Sessao vencida ou navegador que nao deixa: abre o PDF (ou o login) numa aba.
            quadro.remove();
            abrir(url);
        }
    });
    quadro.src = url;
    document.body.append(quadro);
}

async function imprimirNoCelular(url, nome, nomeDoArquivo) {
    try {
        const resposta = await fetch(url, { credentials: 'same-origin' });
        if (!resposta.ok || !resposta.headers.get('Content-Type')?.startsWith('application/pdf')) throw new Error('sem PDF');
        const arquivo = new File([await resposta.blob()], nomeDoArquivo, { type: 'application/pdf' });
        if (!navigator.canShare?.({ files: [arquivo] })) throw new Error('sem compartilhar');
        await navigator.share({ files: [arquivo], title: nome });
    } catch (erro) {
        if (erro?.name !== 'AbortError') window.location.assign(url);
    }
}

document.addEventListener('click', (evento) => {
    const link = evento.target.closest?.('a[data-imprimir]');
    if (!link || evento.ctrlKey || evento.metaKey || evento.shiftKey) return;
    const toque = window.matchMedia('(hover: none) and (pointer: coarse)').matches;
    if (!toque && navigator.pdfViewerEnabled === false) return;
    evento.preventDefault();
    const { nome, arquivo } = link.dataset;
    if (toque) imprimirNoCelular(link.href, nome, arquivo);
    else imprimirNoQuadro(link.href, nome);
});
