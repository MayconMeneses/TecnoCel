// Som curto do aviso de entrega (D-77), gerado no navegador (Web Audio): sem arquivo e sem nada externo. O navegador so
// libera som depois de um toque ou tecla na pagina.
const Contexto = window.AudioContext ?? window.webkitAudioContext;
let ctx = null;

function preparar() {
    if (!Contexto) return null;
    ctx ??= new Contexto();
    return ctx;
}

/** Toca e devolve true; false se o navegador ainda segura o som (tenta de novo depois do primeiro toque). */
export function tocarAviso(urgente) {
    const c = preparar();
    if (!c) return true; // sem suporte a som: nao ha o que esperar
    if (c.state !== 'running') {
        c.resume().catch(() => {});
        return false;
    }
    const notas = urgente ? [988, 1319, 988, 1319, 988, 1319] : [880, 1175, 880, 1175];
    notas.forEach((freq, i) => {
        const inicio = c.currentTime + i * 0.22;
        const som = c.createOscillator();
        const volume = c.createGain();
        som.frequency.value = freq;
        volume.gain.setValueAtTime(0.0001, inicio);
        volume.gain.exponentialRampToValueAtTime(0.35, inicio + 0.02);
        volume.gain.exponentialRampToValueAtTime(0.0001, inicio + 0.2);
        som.connect(volume).connect(c.destination);
        som.start(inicio);
        som.stop(inicio + 0.21);
    });
    return true;
}

/** Chama de volta quando o primeiro toque ou tecla liberar o som. */
export function aoLiberarSom(feito) {
    const liberar = () => {
        const c = preparar();
        if (!c) return;
        c.resume().then(() => {
            if (c.state !== 'running') return;
            document.removeEventListener('pointerup', liberar);
            document.removeEventListener('keydown', liberar);
            feito();
        }).catch(() => {});
    };
    document.addEventListener('pointerup', liberar);
    document.addEventListener('keydown', liberar);
}
