// D-101: assinatura do cliente na tela. O desenho vira PNG no campo escondido ligado ao Livewire; quem confere e guarda
// e o servidor. Um traco por vez (o segundo dedo e ignorado).
let traco = null;

function guardar(caixa, valor) {
    const campo = caixa.querySelector('[data-assinatura-valor]');
    campo.value = valor;
    campo.dispatchEvent(new Event('input', { bubbles: true }));
    // O aviso de quadro vazio some quando a pessoa assina; o proximo envio refaz a mensagem, se houver.
    const aviso = caixa.closest('form')?.querySelector('[data-assinatura-erro]');
    if (aviso && valor !== '') aviso.hidden = true;
}

function ponto(tela, evento) {
    const area = tela.getBoundingClientRect();
    return [((evento.clientX - area.left) * tela.width) / area.width, ((evento.clientY - area.top) * tela.height) / area.height];
}

document.addEventListener('pointerdown', (evento) => {
    const tela = evento.target.closest?.('[data-assinatura] canvas');
    if (!tela || traco || evento.button !== 0) return;
    const pincel = tela.getContext('2d');
    Object.assign(pincel, { lineWidth: 5, lineCap: 'round', lineJoin: 'round', strokeStyle: '#10213a' });
    pincel.beginPath();
    pincel.moveTo(...ponto(tela, evento));
    tela.setPointerCapture(evento.pointerId);
    traco = { tela, pincel, id: evento.pointerId };
});

document.addEventListener('pointermove', (evento) => {
    if (evento.pointerId !== traco?.id) return;
    const pontos = evento.getCoalescedEvents?.() ?? [];
    for (const e of pontos.length ? pontos : [evento]) traco.pincel.lineTo(...ponto(traco.tela, e));
    traco.pincel.stroke();
});

function soltar(evento) {
    if (evento.pointerId !== traco?.id) return;
    const { tela } = traco;
    traco = null;
    guardar(tela.closest('[data-assinatura]'), tela.toDataURL('image/png'));
}
document.addEventListener('pointerup', soltar);
document.addEventListener('pointercancel', soltar);

document.addEventListener('click', (evento) => {
    const caixa = evento.target.closest?.('[data-assinatura-limpar]')?.closest('form')?.querySelector('[data-assinatura]');
    if (!caixa) return;
    const tela = caixa.querySelector('canvas');
    tela.getContext('2d').clearRect(0, 0, tela.width, tela.height);
    guardar(caixa, '');
});
