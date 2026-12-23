// D-103: aplicativo instalado aberto pelo icone com a sessao ainda ativa: nao ha login, entao a abertura da marca (D-90)
// entra aqui. Carregado no comeco do body, sem defer, para cobrir a tela antes do primeiro desenho. So na abertura do
// aplicativo: navegar dentro dele traz a pagina anterior em document.referrer, e atualizar nao e "navigate".
(() => {
    const molde = document.getElementById('molde-abertura');
    const instalado = navigator.standalone === true
        || ['standalone', 'minimal-ui', 'fullscreen', 'window-controls-overlay'].some((modo) => matchMedia(`(display-mode: ${modo})`).matches);
    const tipo = performance.getEntriesByType('navigation')[0]?.type ?? 'navigate';
    const veioDoSistema = document.referrer.startsWith(`${location.origin}/`);
    if (!molde || !instalado || tipo !== 'navigate' || veioDoSistema) return;
    const abertura = molde.content.firstElementChild.cloneNode(true);
    abertura.setAttribute('data-abertura', '');
    molde.after(abertura);
})();
