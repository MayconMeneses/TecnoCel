// Aviso de nova versao (D-24, D-25): compara a versao da pagina com a do servidor e mostra so o botao
// "Atualizar agora". Sem eval e sem codigo inline (CSP, T-12). Nunca recarrega sozinho.
const INTERVALO_MS = 5 * 60 * 1000;
const meta = document.querySelector('meta[name="app-version"]');
const aviso = document.querySelector('[data-aviso-versao]');
const botao = document.querySelector('[data-atualizar-agora]');

function temAlteracaoNaoSalva() {
    for (const campo of document.querySelectorAll('form input, form textarea, form select')) {
        if (campo.closest('[data-aviso-versao]') || campo.type === 'hidden' || campo.type === 'submit') {
            continue;
        }
        if (campo.type === 'checkbox' || campo.type === 'radio') {
            if (campo.checked !== campo.defaultChecked) return true;
        } else if (campo.tagName === 'SELECT') {
            if ([...campo.options].some((o) => o.selected !== o.defaultSelected)) return true;
        } else if (campo.value !== campo.defaultValue) {
            return true;
        }
    }

    return false;
}

if (meta && aviso && botao) {
    const versaoDaPagina = meta.content.trim();
    let mostrando = false;

    const verificar = async () => {
        if (mostrando || document.visibilityState !== 'visible') return;
        try {
            const resposta = await fetch('/versao', { cache: 'no-cache', credentials: 'omit', headers: { Accept: 'text/plain' } });
            if (!resposta.ok) return;
            const atual = (await resposta.text()).trim();
            if (/^[A-Za-z0-9._+-]{1,64}$/.test(atual) && atual !== versaoDaPagina) {
                mostrando = true;
                aviso.hidden = false;
            }
        } catch {
            // Sem rede: tenta de novo na proxima checagem.
        }
    };

    botao.addEventListener('click', () => {
        if (temAlteracaoNaoSalva() && !window.confirm('Há alterações não salvas neste formulário. Atualizar agora vai descartá-las. Continuar?')) {
            return;
        }
        window.location.reload();
    });
    document.addEventListener('visibilitychange', verificar);
    window.setInterval(verificar, INTERVALO_MS);
    verificar();
}
