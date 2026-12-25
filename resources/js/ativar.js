// D-109: le o codigo do fragmento do link de ativacao, tira da barra de endereco e guarda no campo escondido.
const formulario = document.querySelector('[data-ativar]');

if (formulario) {
    const codigo = new URLSearchParams(window.location.hash.slice(1)).get('token') ?? '';
    history.replaceState(null, '', window.location.pathname);
    if (/^[A-Za-z0-9_-]{43}$/.test(codigo)) formulario.elements.token.value = codigo;
    const erro = formulario.querySelector('[data-ativar-erro]');
    if (formulario.elements.token.value === '' && erro.hidden) {
        erro.textContent = 'Este link está incompleto. Abra de novo o link que você recebeu.';
        erro.hidden = false;
        formulario.querySelector('button[type="submit"]').disabled = true;
    }
}
