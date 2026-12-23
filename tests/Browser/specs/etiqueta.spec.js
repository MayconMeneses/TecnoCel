import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';
import { imagemDoPdf } from '../helpers/pdf.js';

// D-104: etiqueta com QR Code. A camera falsa mostra o QR tirado do proprio PDF da etiqueta: o que sai na impressora e o
// que o leitor precisa entender.
async function salvarTamanho(page, valor, aviso) {
    await abrir(page, '/loja/dados');
    const bloco = page.locator('[data-etiqueta-config]');
    await bloco.getByLabel('Tamanho da etiqueta').selectOption(valor);
    await bloco.getByRole('button', { name: 'Salvar etiqueta' }).click();
    await expect(bloco.getByRole('status')).toHaveText(aviso);

    return bloco;
}

/** Camera falsa com o QR parado na frente dela. Vale a partir da proxima pagina aberta; a ultima chamada vence. */
async function cameraMostra(page, qr) {
    await page.addInitScript(({ largura, altura, pontos }) => {
        Object.defineProperty(window, 'isSecureContext', { value: true });
        const dispositivos = navigator.mediaDevices ?? {};
        dispositivos.enumerateDevices = async () => [];
        dispositivos.getUserMedia = async () => {
            const tela = document.createElement('canvas');
            tela.width = 1280;
            tela.height = 960;
            const figura = document.createElement('canvas');
            figura.width = largura;
            figura.height = altura;
            const dados = new ImageData(largura, altura);
            pontos.forEach((v, i) => dados.data.set([v, v, v, 255], i * 4));
            figura.getContext('2d').putImageData(dados, 0, 0);
            const desenhar = () => {
                const c = tela.getContext('2d');
                c.fillStyle = '#ddd';
                c.fillRect(0, 0, 1280, 960);
                c.drawImage(figura, 490, 330, 300, 300);
            };
            desenhar();
            setInterval(desenhar, 100);

            return tela.captureStream(10);
        };
        Object.defineProperty(navigator, 'mediaDevices', { value: dispositivos, configurable: true });
    }, qr);
}

test('liga a etiqueta, imprime, abre a OS pela camera e desliga', async ({ page }) => {
    test.setTimeout(60000);
    await page.setViewportSize({ width: 375, height: 800 });
    const bloco = await salvarTamanho(page, '50x30', 'Etiqueta ligada: 50 x 30 mm.');
    await bloco.screenshot({ path: 'out/capturas/etiqueta-config-375.png' });

    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente Etiqueta ${Date.now()}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 95555-${String(Date.now()).slice(-4)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Samsung');
    await page.getByLabel('Modelo', { exact: true }).fill('Galaxy A15');
    await page.getByLabel('Defeito informado pelo cliente').fill('Tela');
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    const imprimir = page.locator('[data-etiqueta-imprimir]');
    await expect(imprimir).toBeVisible();
    const daOrdem = new URL(page.url()).pathname;
    await page.locator('[data-comprovante]').screenshot({ path: 'out/capturas/etiqueta-os-375.png' });

    const resposta = await page.request.get(await imprimir.getAttribute('href'));
    expect(resposta.headers()['content-type']).toBe('application/pdf');
    const qr = imagemDoPdf(await resposta.body());
    // A mesma etiqueta emitida por outro endereco: um QR que nao e deste sistema.
    const deFora = await page.request.get(await imprimir.getAttribute('href'), { headers: { Host: 'outra-loja.test' } });
    expect(deFora.status()).toBe(200);

    await cameraMostra(page, imagemDoPdf(await deFora.body()));
    await abrir(page, '/ordens');
    await page.getByRole('button', { name: 'Ler etiqueta' }).click();
    await expect(page.getByText('Procurando o código...')).toBeVisible({ timeout: 15000 });
    await page.waitForTimeout(3000);
    expect(new URL(page.url()).pathname, 'QR de fora nao abre nada').toBe('/ordens');
    await expect(page.locator('[data-camera-dialogo]')).toBeVisible();

    await cameraMostra(page, qr);
    await abrir(page, '/ordens');
    await page.screenshot({ path: 'out/capturas/etiqueta-lista-375.png' });
    await page.getByRole('button', { name: 'Ler etiqueta' }).click();
    await page.waitForURL((url) => url.pathname === daOrdem, { timeout: 15000 });
    await expect(page.locator('[data-resumo]')).toContainText('Galaxy A15');

    await salvarTamanho(page, '', 'Etiqueta desligada.');
    await abrir(page, daOrdem);
    await expect(page.locator('[data-comprovante]')).toBeVisible();
    await expect(imprimir).toHaveCount(0);
});
