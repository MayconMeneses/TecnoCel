// Aviso de entrega com hora marcada (D-77): faixa no topo, contagem e som. A lista vem do servidor; a contagem e local.
// So busca de novo com uso recente da tela: consultar sempre manteria a sessao viva e anularia a saida por inatividade.
// Tudo entra por textContent e nada e inline (CSP, T-12). Som, "estou ciente" e o que ja tocou ficam neste aparelho.
import { aoLiberarSom, tocarAviso } from './som-aviso';

const MINUTO = 60 * 1000;
const USO_RECENTE = 5 * MINUTO;
const telaEstreita = window.matchMedia('(max-width: 40rem)');
const faixa = document.querySelector('[data-aviso-entrega]');
const voz = document.querySelector('[data-aviso-entrega-voz]');
const usuario = faixa?.dataset.usuario ?? '';
const CHAVE_SOM = 'tecnocel.entrega.som';
const CHAVE_CIENTE = `tecnocel.entrega.ciente.${usuario}`;
const CHAVE_TOCOU = `tecnocel.entrega.tocou.${usuario}`;
const tituloBase = document.title;

let entregas = [];
let desvio = 0; // relogio do servidor menos o do aparelho
let ultimoUso = Date.now();
let desenhado = '';
let buscando = false;

function ler(chave) {
    try {
        return JSON.parse(localStorage.getItem(chave)) ?? {};
    } catch {
        return {};
    }
}

function gravar(chave, valor) {
    try {
        localStorage.setItem(chave, JSON.stringify(valor));
    } catch {
        // Sem armazenamento no navegador: a escolha nao fica guardada.
    }
}

const somLigado = () => ler(CHAVE_SOM).ligado !== false;
const minutos = (em) => Math.ceil((Date.parse(em) - Date.now() - desvio) / MINUTO);
const marca = (e) => `${e.id}|${e.em}`;
const formatoHora = new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit', timeZone: 'America/Fortaleza' });
const hora = (em) => formatoHora.format(new Date(em));

function nivelDe(min) {
    if (min > 60) return null;
    if (min > 15) return 'aviso';
    return min > 0 ? 'urgente' : 'atrasada';
}

function contagem(min) {
    if (min > 0) return `Entrega em ${min} min`;
    const atraso = -min;
    if (atraso === 0) return 'Entrega agora';
    if (atraso < 60) return `Entrega atrasada há ${atraso} min`;
    if (atraso < 1440) return `Entrega atrasada há ${Math.floor(atraso / 60)} h`;
    const dias = Math.floor(atraso / 1440);
    return `Entrega atrasada há ${dias} ${dias === 1 ? 'dia' : 'dias'}`;
}

/** Guarda so o que ainda esta na lista de entregas, para o armazenamento nao crescer. */
function soVivas(mapa) {
    const vivas = entregas.map(marca);
    return Object.fromEntries(Object.entries(mapa).filter(([chave]) => vivas.some((v) => chave.startsWith(v))));
}

function criar(tag, texto = '', classe = '') {
    const el = document.createElement(tag);
    if (texto) el.textContent = texto;
    if (classe) el.className = classe;
    return el;
}

function linha(e) {
    const li = criar('li', '', e.ciente ? 'ciente' : '');
    li.dataset.nivel = e.nivel;
    const texto = criar('span', '', 'entrega-texto');
    const etapa = e.pronto ? '' : ` · ainda não está pronto (${e.etapa})`;
    texto.append(criar('strong', `${e.ciente ? '' : '⏰ '}${contagem(e.min)} (${hora(e.em)})`), ` · OS ${e.protocolo} · ${e.aparelho} · ${e.cliente}${etapa}`);
    const acoes = criar('span', '', 'entrega-acoes');
    const abrir = criar('a', `Abrir OS ${e.protocolo}`);
    abrir.href = e.url;
    acoes.append(abrir);
    if (!e.ciente) {
        const ciente = criar('button', 'Estou ciente');
        ciente.type = 'button';
        ciente.dataset.ciente = marca(e);
        acoes.append(ciente);
    }
    li.append(texto, acoes);
    return li;
}

function caixaDeSom() {
    const rotulo = criar('label', '', 'som-entrega');
    const caixa = criar('input');
    caixa.type = 'checkbox';
    caixa.dataset.somEntrega = '';
    caixa.checked = somLigado();
    rotulo.append(caixa, 'Avisar com som');
    return rotulo;
}

/** A altura da faixa vai para o CSS, que desce o conteudo no computador. */
function medir() {
    document.body.style.setProperty('--faixa-entrega', `${faixa.hidden ? 0 : faixa.offsetHeight}px`);
}

function desenhar(ativas) {
    const mostrar = telaEstreita.matches ? 1 : 3; // no celular, uma so: a faixa nao pode tomar a tela
    const assinatura = JSON.stringify([mostrar, ativas]);
    if (assinatura === desenhado) return;
    desenhado = assinatura;
    const foco = faixa.contains(document.activeElement) ? document.activeElement : null;
    const ordemDoFoco = foco ? [...faixa.querySelectorAll('a, button, input')].indexOf(foco) : -1;
    const lista = criar('ul');
    ativas.slice(0, mostrar).forEach((e) => lista.append(linha(e)));
    const rodape = criar('div', '', 'entrega-rodape');
    rodape.append(caixaDeSom());
    if (ativas.length > mostrar) {
        const resto = criar('a', `E mais ${ativas.length - mostrar}: ver as ordens`);
        resto.href = faixa.dataset.ordens;
        rodape.append(resto);
    }
    faixa.replaceChildren(lista, rodape);
    faixa.dataset.nivel = ativas[0]?.nivel ?? '';
    faixa.hidden = ativas.length === 0;
    medir();
    // A contagem redesenha a faixa: quem estava nela com o teclado nao perde o lugar.
    if (ordemDoFoco >= 0) faixa.querySelectorAll('a, button, input')[ordemDoFoco]?.focus();
}

/** Toca e anuncia uma vez por entrega e por nivel (aviso e urgente), mesmo trocando de tela ou de aba. */
function alertar(ativas) {
    const tocou = ler(CHAVE_TOCOU);
    const chave = (e) => `${marca(e)}|${e.nivel}`;
    const novas = ativas.filter((e) => !e.ciente && e.nivel !== 'atrasada' && !tocou[chave(e)]);
    if (novas.length === 0) return;
    // Sem toque na pagina o navegador segura o som: nao marca como tocado e tenta de novo.
    if (somLigado() && !tocarAviso(novas.some((e) => e.nivel === 'urgente'))) return;
    novas.forEach((e) => {
        tocou[chave(e)] = 1;
    });
    gravar(CHAVE_TOCOU, soVivas(tocou));
    if (voz) voz.textContent = novas.map((e) => `${contagem(e.min)}, OS ${e.protocolo}`).join('. ');
}

function quadro() {
    document.querySelectorAll('[data-entrega-em]').forEach((el) => {
        const min = minutos(el.dataset.entregaEm);
        const nivel = nivelDe(min);
        if (nivel === null) return;
        el.closest('.quadro-cartao')?.setAttribute('data-entrega', nivel);
        const texto = `${contagem(min)} (${hora(el.dataset.entregaEm)})`;
        if (el.textContent !== texto) el.textContent = texto;
    });
}

function atualizar() {
    document.querySelectorAll('[data-som-entrega]').forEach((c) => {
        c.checked = somLigado();
    });
    const ciente = ler(CHAVE_CIENTE);
    const ativas = entregas
        .map((e) => ({ ...e, min: minutos(e.em), nivel: nivelDe(minutos(e.em)), ciente: Boolean(ciente[marca(e)]) }))
        .filter((e) => e.nivel !== null)
        .sort((a, b) => Number(a.ciente) - Number(b.ciente) || a.min - b.min);
    desenhar(ativas);
    alertar(ativas);
    quadro();
    const pendentes = ativas.filter((e) => !e.ciente);
    const titulo = pendentes.length > 0 ? `(${pendentes.length}) ${contagem(pendentes[0].min)} · ${tituloBase}` : tituloBase;
    if (document.title !== titulo) document.title = titulo;
}

async function buscar() {
    if (buscando) return;
    buscando = true;
    try {
        const resposta = await fetch(faixa.dataset.url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (resposta.ok) {
            const dados = await resposta.json();
            desvio = Date.parse(dados.agora) - Date.now();
            entregas = dados.entregas;
        }
    } catch {
        // Sem rede: segue com a ultima lista e tenta de novo.
    } finally {
        buscando = false;
        atualizar();
    }
}

if (faixa) {
    const usou = () => {
        ultimoUso = Date.now();
    };
    ['pointerdown', 'pointermove', 'keydown'].forEach((tipo) => document.addEventListener(tipo, usou, { passive: true }));
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') buscar();
    });
    document.addEventListener('click', (ev) => {
        const botao = ev.target.closest?.('[data-ciente]');
        if (!botao) return;
        gravar(CHAVE_CIENTE, soVivas({ ...ler(CHAVE_CIENTE), [botao.dataset.ciente]: 1 }));
        atualizar();
    });
    document.addEventListener('change', (ev) => {
        if (!ev.target.matches?.('[data-som-entrega]')) return;
        gravar(CHAVE_SOM, { ligado: ev.target.checked });
        if (ev.target.checked) tocarAviso(false);
        atualizar();
    });
    aoLiberarSom(atualizar);
    window.addEventListener('storage', atualizar);
    telaEstreita.addEventListener('change', atualizar);
    new ResizeObserver(medir).observe(faixa);
    window.setInterval(atualizar, 5000);
    window.setInterval(() => {
        if (document.visibilityState === 'visible' && Date.now() - ultimoUso < USO_RECENTE) buscar();
    }, MINUTO);
    buscar();
}
