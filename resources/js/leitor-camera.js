// Leitura de codigo de barras pela camera (D-53). O botao "Ler pela câmera" fica ao lado do campo do codigo
// (data-camera-para="id do campo"). Ao ler, preenche o campo como se fosse digitado; com data-camera-enviar, envia o
// formulario (a mesma busca do Enter do leitor USB). A imagem e processada so no aparelho, pelo zxing-wasm servido pelo
// proprio sistema: nada de imagem vai ao servidor e nada e guardado. Uma leitura fecha a camera, entao um produto
// parado na frente dela nao e somado varias vezes. Sem codigo inline (CSP, T-12).
import { enderecoDaOrdem } from './etiqueta.js';

const FORMATOS = ['EAN13', 'EAN8', 'UPCA', 'UPCE', 'Code128'];
// Modo IMEI (data-camera-tipo="imei", so em celular e tablet): a caixa tem varios codigos (EAN do produto, serie, IMEI 1
// e 2). Le varios por quadro e aceita so 15 digitos com o digito verificador (Luhn) certo; o resto e ignorado.
// Pedido do dono (2026-12-02): alguns IMEIs nao eram lidos. As caixas usam Code128 na maioria, mas tambem Code39, Code93,
// ITF e codigos 2D (DataMatrix, QR, PDF417, as vezes com os dois IMEIs juntos); e ha caixas com mais de 8 codigos.
const FORMATOS_IMEI = ['Code128', 'Code39', 'Code93', 'ITF', 'DataMatrix', 'QRCode', 'PDF417'];
const MAX_SIMBOLOS_IMEI = 20;

/** IMEI valido: 15 digitos e soma de Luhn multipla de 10. */
export function imeiValido(texto) {
    if (!/^\d{15}$/.test(texto)) return false;
    let soma = 0;
    for (let i = 0; i < 15; i++) {
        let d = Number(texto[14 - i]);
        if (i % 2 === 1) {
            d *= 2;
            if (d > 9) d -= 9;
        }
        soma += d;
    }

    return soma % 10 === 0;
}

/**
 * Primeiro IMEI valido entre os textos lidos. O codigo pode vir com prefixo ("IMEI 35..."), com espacos ou hifens no
 * meio ("35 209006 123456 7") ou com os dois IMEIs colados (30 digitos, comum em QR e DataMatrix).
 */
export function escolherImei(textos) {
    for (const texto of textos) {
        const bruto = String(texto);
        const trechos = [...(bruto.match(/\d+/g) ?? []), ...(bruto.replace(/(\d)[\s-]+(?=\d)/g, '$1').match(/\d+/g) ?? [])];
        for (const trecho of trechos) {
            if (trecho.length % 15 !== 0) continue;
            for (let i = 0; i < trecho.length; i += 15) {
                const parte = trecho.slice(i, i + 15);
                if (imeiValido(parte)) return parte;
            }
        }
    }

    return null;
}
const INTERVALO_MS = 180;

let leitor = null;   // { readBarcodes } depois da primeira carga
let sessao = null;   // camera aberta: { dialogo, video, fluxo, campo, enviar, parar }

async function carregarLeitor() {
    if (leitor) return leitor;
    const [{ prepareZXingModule, readBarcodes }, { default: wasmUrl }] = await Promise.all([
        import('zxing-wasm/reader'),
        import('zxing-wasm/reader/zxing_reader.wasm?url'),
    ]);
    // O padrao do zxing-wasm busca o .wasm numa CDN; aqui ele vem do proprio sistema (connect-src 'self').
    await prepareZXingModule({ overrides: { locateFile: (caminho, prefixo) => (caminho.endsWith('.wasm') ? wasmUrl : prefixo + caminho) }, fireImmediately: true });
    leitor = { readBarcodes };

    return leitor;
}

function el(tag, attrs = {}, texto = '') {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) n.setAttribute(k, v);
    if (texto) n.textContent = texto;

    return n;
}

function montarDialogo() {
    const dialogo = el('dialog', { class: 'camera-dialogo', 'aria-labelledby': 'camera-titulo', 'data-camera-dialogo': '' });
    const titulo = el('h2', { id: 'camera-titulo' }, 'Ler código pela câmera');
    const video = el('video', { playsinline: '', muted: '', autoplay: '', 'aria-hidden': 'true' });
    const mira = el('div', { class: 'camera-mira', 'aria-hidden': 'true' });
    const quadro = el('div', { class: 'camera-quadro' });
    quadro.append(video, mira);
    const status = el('p', { class: 'camera-status', role: 'status', 'aria-live': 'polite' }, 'Abrindo a câmera...');
    const acoes = el('p', { class: 'acoes' });
    const lanterna = el('button', { type: 'button', hidden: '', 'data-camera-lanterna': '' }, 'Ligar lanterna');
    const trocar = el('button', { type: 'button', hidden: '', 'data-camera-trocar': '' }, 'Trocar câmera');
    const fechar = el('button', { type: 'button', 'data-camera-fechar': '' }, 'Fechar câmera');
    acoes.append(lanterna, trocar, fechar);
    const dica = el('p', { class: 'dica' }, 'Aponte para o código de barras. Sem câmera, digite o código ou use o leitor.');
    dialogo.append(titulo, quadro, status, acoes, dica);
    video.muted = true;
    document.body.append(dialogo);

    return { dialogo, video, status, lanterna, trocar, fechar, dica };
}

function mensagemDeErro(erro) {
    const nome = erro?.name ?? '';
    if (nome === 'NotAllowedError' || nome === 'SecurityError') return 'Permissão da câmera negada. Libere a câmera nas configurações do navegador ou digite o código.';
    if (nome === 'NotFoundError' || nome === 'OverconstrainedError') return 'Nenhuma câmera encontrada neste aparelho. Digite o código ou use o leitor.';
    if (nome === 'NotReadableError') return 'A câmera está em uso por outro aplicativo. Feche o outro aplicativo e tente de novo.';

    return 'Não foi possível abrir a câmera ou o leitor. Digite o código ou use o leitor.';
}

function pararFluxo(fluxo) {
    fluxo?.getTracks().forEach((t) => t.stop());
}

async function abrirFluxo(video, idDaCamera) {
    const fluxo = await navigator.mediaDevices.getUserMedia({
        audio: false,
        // 1920 x 1080 quando a camera da: o codigo do IMEI costuma ser pequeno e fino, e mais pixels por barra ajudam.
        video: idDaCamera ? { deviceId: { exact: idDaCamera }, width: { ideal: 1920 }, height: { ideal: 1080 } } : { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
    });
    video.srcObject = fluxo;
    await video.play().catch(() => {});

    return fluxo;
}

function encerrar() {
    if (!sessao) return;
    const s = sessao;
    sessao = null;
    s.parar = true;
    pararFluxo(s.fluxo);
    s.ui.video.srcObject = null;
    if (s.ui.dialogo.open) s.ui.dialogo.close();
    s.ui.dialogo.remove();
    s.botao?.focus();
}

function preencher(campo, texto, enviar) {
    campo.value = texto;
    campo.dispatchEvent(new Event('input', { bubbles: true }));
    campo.dispatchEvent(new Event('change', { bubbles: true }));
    campo.focus();
    if (enviar && campo.form) campo.form.requestSubmit();
}

async function lerQuadros(s) {
    const tela = document.createElement('canvas');
    const ctx = tela.getContext('2d', { willReadFrequently: true });
    let ocupado = false;
    let quadro = 0;
    const passo = async () => {
        if (s.parar) return;
        const v = s.ui.video;
        if (!ocupado && v.readyState >= 2 && v.videoWidth > 0) {
            ocupado = true;
            try {
                // Alterna o quadro inteiro (reduzido a ate 1280 px) com o centro, na mira, em resolucao cheia: um codigo
                // pequeno, que some ao reduzir o quadro, ainda e lido no recorte do centro.
                const centro = quadro++ % 2 === 1;
                const lx = centro ? Math.round(v.videoWidth * 0.7) : v.videoWidth;
                const ly = centro ? Math.round(v.videoHeight * 0.5) : v.videoHeight;
                const escala = centro ? 1 : Math.min(1, 1280 / v.videoWidth);
                tela.width = Math.round(lx * escala);
                tela.height = Math.round(ly * escala);
                ctx.drawImage(v, (v.videoWidth - lx) / 2, (v.videoHeight - ly) / 2, lx, ly, 0, 0, tela.width, tela.height);
                const opcoes = s.imei ? { formats: FORMATOS_IMEI, maxNumberOfSymbols: MAX_SIMBOLOS_IMEI } : { formats: s.etiqueta ? ['QRCode'] : FORMATOS, maxNumberOfSymbols: 1 };
                const achados = await leitor.readBarcodes(ctx.getImageData(0, 0, tela.width, tela.height), { ...opcoes, tryHarder: true });
                const validos = achados.filter((r) => r.isValid && r.text).map((r) => r.text);
                const texto = s.imei ? escolherImei(validos) : (s.etiqueta ? enderecoDaOrdem(validos[0] ?? '') : validos[0] ?? null);
                if (texto && !s.parar) {
                    navigator.vibrate?.(60);
                    const { campo, enviar, etiqueta } = s;
                    encerrar();
                    if (etiqueta) location.assign(texto);
                    else preencher(campo, texto, enviar);

                    return;
                }
            } catch {
                // quadro ruim: tenta o proximo
            } finally {
                ocupado = false;
            }
        }
        setTimeout(passo, INTERVALO_MS);
    };
    passo();
}

async function configurarControles(s) {
    const faixa = s.fluxo.getVideoTracks()[0];
    const capacidades = faixa?.getCapabilities?.() ?? {};
    s.ui.lanterna.hidden = !capacidades.torch;
    // Foco continuo quando a camera permite: sem ele, alguns celulares ficam com o codigo de perto desfocado.
    if (capacidades.focusMode?.includes?.('continuous')) {
        faixa.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
    }
    let acesa = false;
    s.ui.lanterna.onclick = async () => {
        acesa = !acesa;
        await faixa.applyConstraints({ advanced: [{ torch: acesa }] }).catch(() => { acesa = false; });
        s.ui.lanterna.textContent = acesa ? 'Desligar lanterna' : 'Ligar lanterna';
    };
    const cameras = (await navigator.mediaDevices.enumerateDevices().catch(() => [])).filter((d) => d.kind === 'videoinput');
    s.ui.trocar.hidden = cameras.length < 2;
    s.ui.trocar.onclick = async () => {
        const atual = faixa?.getSettings?.().deviceId;
        const proxima = cameras[(cameras.findIndex((c) => c.deviceId === atual) + 1) % cameras.length];
        pararFluxo(s.fluxo);
        try {
            s.fluxo = await abrirFluxo(s.ui.video, proxima.deviceId);
            configurarControles(s);
        } catch (erro) {
            s.ui.status.textContent = mensagemDeErro(erro);
        }
    };
}

async function abrir(botao) {
    const campo = document.getElementById(botao.dataset.cameraPara ?? '');
    const etiqueta = botao.dataset.cameraTipo === 'etiqueta';
    if ((!campo && !etiqueta) || sessao) return;
    const ui = montarDialogo();
    if (etiqueta) ui.dica.textContent = 'Aponte para o QR Code da etiqueta colada no aparelho.';
    sessao = { ui, botao, campo, enviar: botao.hasAttribute('data-camera-enviar'), imei: botao.dataset.cameraTipo === 'imei', etiqueta, parar: false, fluxo: null };
    const s = sessao;
    ui.fechar.onclick = encerrar;
    ui.dialogo.addEventListener('close', encerrar);
    ui.dialogo.showModal();
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        ui.status.textContent = 'A câmera precisa de conexão segura (HTTPS) e de um navegador com acesso à câmera. Digite o código ou use o leitor.';

        return;
    }
    try {
        await carregarLeitor();
        if (s.parar) return;
        s.fluxo = await abrirFluxo(ui.video);
        if (s.parar) {
            pararFluxo(s.fluxo);

            return;
        }
        ui.status.textContent = s.imei ? 'Procurando o código do IMEI (os outros códigos da caixa são ignorados)...' : 'Procurando o código...';
        configurarControles(s);
        lerQuadros(s);
    } catch (erro) {
        ui.status.textContent = mensagemDeErro(erro);
    }
}

document.addEventListener('click', (e) => {
    const botao = e.target.closest?.('[data-camera-para]');
    if (botao) {
        e.preventDefault();
        abrir(botao);
    }
});
// Nunca deixa a camera ligada em segundo plano.
document.addEventListener('visibilitychange', () => { if (document.hidden) encerrar(); });
window.addEventListener('pagehide', encerrar);
document.addEventListener('livewire:navigating', encerrar);
