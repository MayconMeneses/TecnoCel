import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Foto de verdade, desenhada no navegador, para a sugestao mostrar ao lado do nome.
const foto = (page) => page.evaluate(() => {
    const c = document.createElement('canvas');
    c.width = 400;
    c.height = 300;
    const x = c.getContext('2d');
    x.fillStyle = '#d8e6f7';
    x.fillRect(0, 0, 400, 300);
    x.fillStyle = '#0b4f9c';
    x.fillRect(150, 50, 100, 200);
    return c.toDataURL('image/jpeg').split(',')[1];
});

// D-115: pesquisa com sugestoes na venda. Cadastra pela tela, acha escrevendo sem acento, escolhe e vende.
for (const [largura, altura] of [[320, 640], [390, 844], [768, 1024], [1366, 768], [1920, 1080]]) {
    test(`pesquisa do estoque na venda em ${largura} px`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: altura });
        const marca = `${largura}x${String(Date.now()).slice(-6)}`;
        await abrir(page, '/estoque/novo');
        await page.getByLabel('Acessório', { exact: true }).check();
        await page.getByLabel(/^Nome/).fill(`Película câmera ${marca} para celular com nome bem comprido`);
        await page.getByLabel(/^Quantidade/).first().fill('4');
        await page.getByLabel(/^Custo/).fill('10,00');
        await page.getByLabel(/^Preço/).fill('35,00');
        const enviada = page.waitForResponse((r) => r.url().includes('upload-file'));
        await page.getByLabel(/^Foto do item/).setInputFiles({ name: 'produto.jpg', mimeType: 'image/jpeg', buffer: Buffer.from(await foto(page), 'base64') });
        await enviada;
        await page.getByRole('button', { name: /Cadastrar|Salvar/ }).first().click();
        await expect(page).toHaveURL(/estoque\/[0-9a-f-]{36}/);

        await abrirVendas(page);
        await page.getByLabel('Acessório', { exact: true }).check();
        const campo = page.getByLabel('Pesquisar no estoque');
        await campo.pressSequentially(`pelicula ${marca}`, { delay: 25 });
        const sugestao = page.getByRole('list', { name: 'Itens encontrados no estoque' }).getByRole('button');
        await expect(sugestao).toHaveCount(1);
        await expect.poll(() => sugestao.locator('img').evaluate((i) => i.naturalWidth)).toBeGreaterThan(0);
        expect((await sugestao.boundingBox()).height).toBeGreaterThanOrEqual(43.5);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
        if ([320, 1366].includes(largura)) await page.locator('[data-item-carrinho]').screenshot({ path: `out/venda-pesquisa-${largura}.png` });
        await campo.press('Enter');
        await expect(page.locator('[data-item-escolhido]')).toContainText('4 em estoque');
        await expect(page.getByLabel('Preço de venda, cada (R$)')).toHaveValue('35,00');
        await page.getByRole('button', { name: 'Trocar item' }).click();
        await campo.fill('nada com este nome');
        await expect(page.locator('[data-sem-resultado]')).toBeVisible();
        await campo.fill(marca);
        await sugestao.click();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
        await page.getByRole('button', { name: 'Adicionar ao carrinho' }).click();
        await expect(page.locator('[data-cart-lines] li')).toContainText(marca);
        await page.locator('[data-cart-lines] li').getByRole('button', { name: /Tirar/ }).click();
    });
}
