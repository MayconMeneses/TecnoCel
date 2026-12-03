import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Pedido do dono (2026-12-01): no campo de IMEI (so celular e tablet), a camera le o codigo do IMEI, nao o codigo de
// barras do produto. A camera falsa desenha, no mesmo quadro, um EAN-13 (o do produto na caixa) e um Code128 com o
// IMEI. O modo IMEI ignora o EAN e preenche o IMEI; so com o EAN, o campo fica vazio e a camera continua procurando.
// Zero violacao de CSP (fixture automatica).
function ean13() {
    const corpo = `7${String(Date.now()).slice(-11)}`;
    const soma = [...corpo].reverse().reduce((s, d, i) => s + Number(d) * (i % 2 === 0 ? 3 : 1), 0);

    return corpo + String((10 - (soma % 10)) % 10);
}

function imei() {
    const corpo = `35${String(Date.now()).slice(-12)}`;
    const soma = [...corpo].reverse().reduce((s, ch, i) => {
        let d = Number(ch);
        if (i % 2 === 0) {
            d *= 2;
            if (d > 9) d -= 9;
        }

        return s + d;
    }, 0);

    return corpo + String((10 - (soma % 10)) % 10);
}

async function cameraComCodigos(page, ean, codigo128, tipo = '128') {
    await page.addInitScript(({ ean, codigo128, tipo }) => {
        // Code 39 (so digitos e o '*' de inicio e fim): 9 elementos (barra, espaco, ...), n = estreito, w = largo.
        const C39 = { 0: 'nnnwwnwnn', 1: 'wnnwnnnnw', 2: 'nnwwnnnnw', 3: 'wnwwnnnnn', 4: 'nnnwwnnnw', 5: 'wnnwwnnnn', 6: 'nnwwwnnnn', 7: 'nnnwnnwnw', 8: 'wnnwnnwnn', 9: 'nnwwnnwnn', '*': 'nwnnwnwnn' };
        const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
        const G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
        const R = L.map((p) => [...p].map((b) => (b === '0' ? '1' : '0')).join(''));
        const PARIDADE = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];
        // Code 128: larguras (barra, espaco, ...) dos valores 0 a 106 (106 = parada, com a barra final de 2 modulos).
        const C128 = ['212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313', '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111', '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412', '211214', '211232', '2331112'];
        window.__cameraLigada = 0;
        navigator.mediaDevices.getUserMedia = async () => {
            const d = [...ean].map(Number);
            let bits = '101';
            for (let i = 1; i <= 6; i++) bits += (PARIDADE[d[0]][i - 1] === 'L' ? L : G)[d[i]];
            bits += '01010';
            for (let i = 7; i <= 12; i++) bits += R[d[i]];
            bits += '101';
            let larguras = '';
            if (codigo128 && tipo === '39') {
                // Larguras em modulos (estreito 1, largo 3) com o espaco estreito entre os caracteres.
                larguras = [...`*${codigo128}*`].map((c) => [...C39[c]].map((e) => (e === 'w' ? '3' : '1')).join('')).join('1');
            } else if (codigo128) {
                // '128C': conjunto C (105 = inicio C), pares de digitos, cabe o dobro na mesma largura; senao, conjunto B (104).
                const valores = tipo === '128C'
                    ? [105, ...codigo128.match(/\d\d/g).map(Number)]
                    : [104, ...[...codigo128].map((c) => c.charCodeAt(0) - 32)];
                const soma = valores.reduce((s, v, i) => s + v * Math.max(i, 1), 0) % 103;
                larguras = [...valores, soma, 106].map((v) => C128[v]).join('');
            }
            const tela = document.createElement('canvas');
            tela.width = 640;
            tela.height = 480;
            const ctx = tela.getContext('2d');
            const desenhar = () => {
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, 640, 480);
                ctx.fillStyle = '#000';
                [...bits].forEach((b, i) => { if (b === '1') ctx.fillRect(100 + i * 3, 30, 3, 150); });
                let x = 60;
                [...larguras].forEach((w, i) => {
                    if (i % 2 === 0) ctx.fillRect(x, 270, Number(w) * 2, 170);
                    x += Number(w) * 2;
                });
            };
            desenhar();
            setInterval(desenhar, 100);
            const fluxo = tela.captureStream(10);
            window.__cameraLigada += 1;
            fluxo.getTracks().forEach((t) => {
                const parar = t.stop.bind(t);
                t.stop = () => { window.__cameraLigada -= 1; parar(); };
            });

            return fluxo;
        };
    }, { ean, codigo128, tipo });
}

// Venda de aparelho celular (o mesmo campo e botao do cadastro no estoque); a OS usa o mesmo modo do leitor.
async function abrirCampoImei(page) {
    await abrirVendas(page);
    await page.getByLabel('Aparelho', { exact: true }).check();
    await page.getByRole('button', { name: 'Ler o IMEI pela câmera' }).click();
}

test('venda de celular: na caixa com o codigo do produto e o do IMEI, a camera preenche o IMEI', async ({ page }) => {
    const codigo = imei();
    await cameraComCodigos(page, ean13(), codigo);
    await abrirCampoImei(page);

    await expect(page.getByLabel('IMEI (opcional)')).toHaveValue(codigo, { timeout: 15000 });
    await expect(page.locator('[data-camera-dialogo]')).toHaveCount(0);
    expect(await page.evaluate(() => window.__cameraLigada)).toBe(0);
});

// Pedido do dono (2026-12-02): alguns IMEIs nao eram lidos. Cada caso abaixo falhava antes da correcao.
test('IMEI em Code39 (usado em algumas caixas) e lido', async ({ page }) => {
    const codigo = imei();
    await cameraComCodigos(page, ean13(), codigo, '39');
    await abrirCampoImei(page);

    await expect(page.getByLabel('IMEI (opcional)')).toHaveValue(codigo, { timeout: 15000 });
});

test('os dois IMEIs colados num codigo so (30 digitos): preenche o primeiro valido', async ({ page }) => {
    const um = imei();
    const dois = `86${um.slice(2, 14)}`;
    const soma = [...dois].reverse().reduce((s, ch, i) => { let d = Number(ch); if (i % 2 === 0) { d *= 2; if (d > 9) d -= 9; } return s + d; }, 0);
    await cameraComCodigos(page, ean13(), um + dois + String((10 - (soma % 10)) % 10), '128C');
    await abrirCampoImei(page);

    await expect(page.getByLabel('IMEI (opcional)')).toHaveValue(um, { timeout: 15000 });
});

test('IMEI com espacos no codigo ("35 209006 123456 7") e lido sem os espacos', async ({ page }) => {
    const codigo = imei();
    await cameraComCodigos(page, ean13(), `${codigo.slice(0, 2)} ${codigo.slice(2, 8)} ${codigo.slice(8, 14)} ${codigo.slice(14)}`);
    await abrirCampoImei(page);

    await expect(page.getByLabel('IMEI (opcional)')).toHaveValue(codigo, { timeout: 15000 });
});

test('venda de celular: so com o codigo do produto na frente, o campo do IMEI fica vazio e a camera continua procurando', async ({ page }) => {
    await cameraComCodigos(page, ean13(), '');
    await abrirCampoImei(page);

    const dialogo = page.locator('[data-camera-dialogo]');
    await expect(dialogo).toContainText('Procurando o código do IMEI');
    await page.waitForTimeout(3000);
    await expect(page.getByLabel('IMEI (opcional)')).toHaveValue('');
    await page.getByRole('button', { name: 'Fechar câmera' }).click();
    await expect(dialogo).toHaveCount(0);
});
