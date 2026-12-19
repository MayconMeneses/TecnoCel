// Faixa "O suporte está conectado" para o administrador (D-85): consulta leve a cada 30 s, como o aviso da D-77.
const faixa = document.querySelector('[data-suporte-admin]');

async function atualizar() {
    if (!faixa || document.hidden) return;
    try {
        const resposta = await fetch(faixa.dataset.url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!resposta.ok) return;
        const dados = await resposta.json();
        faixa.hidden = dados.conectado !== true;
        const email = faixa.querySelector('[data-suporte-email]');
        if (email) email.textContent = typeof dados.email === 'string' ? dados.email : '';
    } catch {
        // sem rede: mantém o que já está na tela
    }
}

if (faixa) {
    window.setInterval(atualizar, 30000);
    document.addEventListener('visibilitychange', atualizar);
}
