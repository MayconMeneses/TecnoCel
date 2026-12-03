import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-53: leitura do codigo pela camera. O Chromium de teste nao tem camera: a camera falsa e um canvas que desenha um
// EAN-13 de verdade (barras pela tabela GS1), entregue como fluxo de video. O zxing-wasm le o quadro no navegador, o
// campo e preenchido e a busca roda, como no leitor USB. Tambem: permissao negada mantem a digitacao, e fechar desliga
// a camera. Zero violacao de CSP (fixture automatica): o .wasm vem do proprio sistema.
function ean13() {
    const corpo = `0${String(Date.now()).slice(-11)}`;
    const soma = [...corpo].reverse().reduce((s, d, i) => s + Number(d) * (i % 2 === 0 ? 3 : 1), 0);

    return corpo + String((10 - (soma % 10)) % 10);
}

// Instala, antes da pagina carregar, uma camera falsa. modo "codigo" desenha o EAN-13; "negada" recusa a permissao.
async function cameraFalsa(page, modo, codigo = '') {
    await page.addInitScript(({ modo, codigo }) => {
        const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
        const G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
        const R = L.map((p) => [...p].map((b) => (b === '0' ? '1' : '0')).join(''));
        const PARIDADE = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];
        window.__cameraLigada = 0;
        navigator.mediaDevices.getUserMedia = async () => {
            if (modo === 'negada') throw new DOMException('negada no teste', 'NotAllowedError');
            const d = [...codigo].map(Number);
            let bits = '101';
            for (let i = 1; i <= 6; i++) bits += (PARIDADE[d[0]][i - 1] === 'L' ? L : G)[d[i]];
            bits += '01010';
            for (let i = 7; i <= 12; i++) bits += R[d[i]];
            bits += '101';
            const tela = document.createElement('canvas');
            tela.width = 640;
            tela.height = 360;
            const ctx = tela.getContext('2d');
            const desenhar = () => {
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, 640, 360);
                ctx.fillStyle = '#000';
                [...bits].forEach((b, i) => { if (b === '1') ctx.fillRect(60 + i * 5, 60, 5, 240); });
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
    }, { modo, codigo });
}

test('venda: ler pela camera preenche o campo e escolhe o item do estoque; a camera desliga', async ({ page }) => {
    const codigo = ean13();
    const nome = `Capa câmera ${codigo.slice(-5)}`;
    await cameraFalsa(page, 'codigo', codigo);

    // Item com esse codigo, cadastrado lendo pela camera tambem.
    await abrir(page, '/estoque/novo');
    await page.getByLabel('Acessório', { exact: true }).check();
    await page.getByLabel('Nome do item').fill(nome);
    await page.getByRole('button', { name: 'Ler pela câmera' }).click();
    await expect(page.getByLabel('Código de barras (opcional)')).toHaveValue(codigo, { timeout: 15000 });
    await expect(page.locator('[data-camera-dialogo]')).toHaveCount(0);
    expect(await page.evaluate(() => window.__cameraLigada)).toBe(0);
    await page.getByLabel('Quantidade que entra').fill('2');
    await page.getByLabel('Preço de venda (R$, opcional)').fill('30,00');
    await page.getByRole('button', { name: 'Cadastrar item' }).click();
    await expect(page.getByRole('heading', { name: nome })).toBeVisible();

    await abrirVendas(page);
    await page.getByRole('button', { name: 'Ler pela câmera' }).click();
    // D-53: a leitura pela camera poe o item no carrinho, com o preco do estoque.
    await expect(page.locator('[data-cart-lines] li')).toContainText(nome, { timeout: 15000 });
    await expect(page.locator('#cart-preco-0')).toHaveValue('30,00');
    expect(await page.evaluate(() => window.__cameraLigada)).toBe(0);
});

test('permissao negada: mensagem clara, fechar volta para a digitacao', async ({ page }) => {
    await cameraFalsa(page, 'negada');
    await abrir(page, '/estoque');
    await page.getByRole('button', { name: 'Ler pela câmera' }).click();
    await expect(page.locator('[data-camera-dialogo]')).toContainText('Permissão da câmera negada');
    await page.getByRole('button', { name: 'Fechar câmera' }).click();
    await expect(page.locator('[data-camera-dialogo]')).toHaveCount(0);
    await page.getByLabel('Código de barras ou IMEI').fill('NAO-EXISTE-1');
    await page.getByLabel('Código de barras ou IMEI').press('Enter');
    await expect(page.getByText('Código não encontrado no estoque')).toBeVisible();
});
