// D-114: posto de impressao. O computador ligado a impressora busca os cupons da loja e entrega os bytes prontos.
import { escolher, reabrir, suporta } from './ligacao';

const GUARDADO = 'tecnocel.posto-impressao';
let ligada = null;
let parado = false;

const ler = () => { try { return JSON.parse(localStorage.getItem(GUARDADO)); } catch { return null; } };
const faixa = () => document.querySelector('[data-posto-impressao]');

function avisar(texto, tom = '') {
    const f = faixa();
    if (!f) return;
    f.hidden = texto === '';
    f.dataset.tom = tom;
    f.querySelector('[data-posto-texto]').textContent = texto;
    f.querySelector('[data-posto-religar]').hidden = tom !== 'erro';
}

async function mandar(caminho, corpo = {}) {
    const r = await fetch(caminho, {
        method: 'POST', credentials: 'same-origin', body: JSON.stringify(corpo),
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': faixa().dataset.token },
    });
    if (!r.ok) throw Object.assign(new Error('http'), { status: r.status });
    return r.json();
}

const paraBytes = (b64) => Uint8Array.from(atob(b64), (c) => c.charCodeAt(0));

async function passo(posto) {
    let cupom;
    try {
        cupom = (await mandar(`/impressao/postos/${posto.id}/proximo`)).cupom;
    } catch (e) {
        // Impressora apagada, sem permissao ou sessao encerrada: para de perguntar ate recarregar a tela.
        if ([401, 403, 404, 419].includes(e.status)) parado = true;
        return;
    }
    if (!cupom) return;
    try {
        await ligada.enviar(paraBytes(cupom.bytes));
        await mandar(`/impressao/cupons/${cupom.id}/resultado`, { ok: true });
        avisar(`${posto.nome}: cupom enviado.`, 'ok');
    } catch (e) {
        ligada = null;
        avisar(`${posto.nome}: ${e.message === 'http' ? 'sem conexão com o sistema.' : e.message}`, 'erro');
        await mandar(`/impressao/cupons/${cupom.id}/resultado`, { ok: false, erro: String(e.message).slice(0, 200) }).catch(() => {});
    }
}

async function rodar() {
    // Uma aba so por computador fala com a impressora.
    await navigator.locks.request(GUARDADO, async () => {
        for (;;) {
            const posto = ler();
            if (posto && faixa() && !parado) {
                if (!ligada) {
                    try { ligada = await reabrir(posto.ligacao); } catch { ligada = null; }
                    if (!ligada) avisar(`${posto.nome}: impressora desligada deste computador.`, 'erro');
                    else avisar(`${posto.nome}: pronta para imprimir.`, 'ok');
                }
                if (ligada) await passo(posto);
            }
            await new Promise((r) => setTimeout(r, 3000));
        }
    });
}

async function ligar(posto) {
    if (!suporta(posto.ligacao)) {
        avisar('Este navegador não fala com a impressora. Use Chrome ou Edge no computador, ou Chrome no Android.', 'erro');
        return;
    }
    try {
        await ligada?.fechar().catch(() => {});
        ligada = null;
        ligada = await escolher(posto.ligacao);
        localStorage.setItem(GUARDADO, JSON.stringify(posto));
        parado = false;
        avisar(`${posto.nome}: pronta para imprimir.`, 'ok');
    } catch (e) {
        avisar(e.name === 'NotFoundError' ? 'Nenhuma impressora escolhida.' : `Não consegui ligar a impressora. ${e.message}`, 'erro');
    }
}

document.addEventListener('click', (evento) => {
    const botao = evento.target.closest?.('[data-termica-ligar]');
    if (botao) ligar({ id: botao.dataset.termicaLigar, ligacao: botao.dataset.termicaLigacao, nome: botao.dataset.termicaNome });
    if (evento.target.closest?.('[data-posto-religar]')) { const p = ler(); if (p) ligar(p); }
    if (evento.target.closest?.('[data-posto-esquecer]')) { localStorage.removeItem(GUARDADO); ligada?.fechar().catch(() => {}); ligada = null; avisar(''); }
});

if (faixa() && 'locks' in navigator) rodar();
