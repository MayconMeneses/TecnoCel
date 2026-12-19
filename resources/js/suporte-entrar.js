// Entrada do Modo Suporte (D-81): o token vem no fragmento do link (#token=...&cliente=...). O fragmento sai da barra
// de endereco antes de qualquer coisa (nao fica no historico) e vai ao servidor por POST, uma vez. Sem nada inline (CSP).
const formulario = document.querySelector('[data-suporte-entrar]');

if (formulario && !formulario.querySelector('[role="alert"]')) {
    const dados = new URLSearchParams(window.location.hash.slice(1));
    history.replaceState(null, '', window.location.pathname);
    const token = dados.get('token') ?? '';
    const cliente = dados.get('cliente') ?? '';
    const status = formulario.querySelector('[data-suporte-entrar-status]');
    if (/^[A-Za-z0-9_-]{20,200}$/.test(token) && /^[1-9][0-9]{0,9}$/.test(cliente)) {
        formulario.elements.token.value = token;
        formulario.elements.cliente.value = cliente;
        formulario.submit();
    } else if (status) {
        status.textContent = 'Link de suporte inválido. Gere outro link no painel.';
    }
}
