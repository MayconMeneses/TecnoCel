import { abrir, abrirVendas, fotoDeProduto } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-117: venda rapida pela lista com foto e abas, do toque no + ate o recebimento. D-118: apagar o produto no fim.
const semRolagem = (page) => page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);

async function cadastrar(page, nome, preco, comFoto = false) {
    await abrir(page, '/estoque/novo');
    await page.getByLabel('Acessório', { exact: true }).check();
    await page.getByLabel(/^Nome/).fill(nome);
    await page.getByLabel(/^Quantidade/).first().fill('3');
    await page.getByLabel(/^Custo/).fill('10,00');
    await page.getByLabel(/^Preço/).fill(preco);
    if (comFoto) {
        const enviada = page.waitForResponse((r) => r.url().includes('upload-file'));
        await page.getByLabel(/^Foto do item/).setInputFiles({ name: 'produto.jpg', mimeType: 'image/jpeg', buffer: Buffer.from(await fotoDeProduto(page), 'base64') });
        await enviada;
    }
    await page.getByRole('button', { name: /Cadastrar|Salvar/ }).first().click();
    await expect(page).toHaveURL(/estoque\/[0-9a-f-]{36}/);
}

for (const [largura, altura] of [[320, 640], [390, 844], [768, 1024], [1366, 768], [1920, 1080]]) {
    test(`venda rapida em ${largura} px`, async ({ page }) => {
        test.slow();
        await page.setViewportSize({ width: largura, height: altura });
        const m = `${largura}x${String(Date.now()).slice(-6)}`;
        await cadastrar(page, `Carregador turbo ${m} com nome bem comprido para celular`, '49,90', true);
        await cadastrar(page, `Carregador simples ${m}`, '25,00');
        await abrirVendas(page);

        const lista = page.getByRole('list', { name: 'Produtos para vender' });
        await page.getByRole('button', { name: 'Carregador', exact: true }).click();
        await expect(page.getByRole('button', { name: 'Carregador', exact: true })).toHaveAttribute('aria-pressed', 'true');
        await page.locator('#sale-code').fill(m);
        await expect(lista.getByRole('listitem')).toHaveCount(2);
        await expect.poll(() => lista.locator('img').first().evaluate((i) => i.naturalWidth)).toBeGreaterThan(0);
        const simples = lista.getByRole('listitem').filter({ hasText: 'simples' });
        const mais = simples.getByRole('button', { name: /^Pôr/ });
        await mais.click();
        await expect(simples.locator('output')).toHaveText('1');
        await mais.click();
        await expect(simples.locator('output')).toHaveText('2');
        await lista.getByRole('listitem').filter({ hasText: 'turbo' }).getByRole('button', { name: /^Pôr/ }).click();
        await expect(page.locator('[data-barra-receber]')).toContainText('R$ 99,90');
        for (const b of await page.locator('[data-prateleira] button:visible, [data-barra-receber] a').all()) {
            const c = await b.boundingBox();
            expect(Math.min(c.width, c.height)).toBeGreaterThanOrEqual(43.5);
        }
        for (const linha of await lista.getByRole('listitem').all()) {
            const [preco, toques] = [await linha.locator('.prateleira-preco').boundingBox(), await linha.locator('.prateleira-toques').boundingBox()];
            const cobre = preco.x + preco.width > toques.x && toques.x + toques.width > preco.x && preco.y + preco.height > toques.y && toques.y + toques.height > preco.y;
            expect(cobre, 'os botoes nao cobrem o preco').toBe(false);
        }
        expect(await semRolagem(page)).toBe(true);
        await page.screenshot({ path: `out/capturas/venda-rapida-${largura}.png` });

        await simples.getByRole('button', { name: /^Tirar/ }).click();
        await expect(page.locator('[data-barra-receber]')).toContainText('R$ 74,90');
        await page.getByRole('link', { name: 'Receber', exact: true }).click();
        await expect(page.locator('#receber')).toBeInViewport();
        await page.getByRole('button', { name: 'Finalizar venda' }).click();
        await expect(page.locator('[data-carrinho-vazio]')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Mais vendidos' })).toBeVisible();
        await page.locator('#sale-code').fill(`simples ${m}`);
        await expect(lista.getByRole('listitem')).toHaveCount(1);
        await expect(lista.getByRole('listitem')).toContainText('2 em estoque');
    });
}

test('corrigir o nome e apagar o produto pela tela do item', async ({ page }) => {
    page.on('dialog', (d) => d.accept());
    await page.setViewportSize({ width: 390, height: 844 });
    const m = String(Date.now()).slice(-8);
    await cadastrar(page, `Carregadro ${m}`, '25,00');
    await page.getByText('Ver e mudar nome, preço').click();
    await page.getByLabel('Nome do item').fill(`Carregador ${m}`);
    await page.getByRole('button', { name: 'Salvar dados do item' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText(`Carregador ${m}`);
    await page.getByText('Apagar produto', { exact: true }).first().click();
    await page.locator('[data-apagar-produto]').screenshot({ path: 'out/capturas/apagar-produto-390.png' });
    expect(await semRolagem(page)).toBe(true);
    await page.getByRole('button', { name: 'Apagar produto' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Produto apagado' })).toBeVisible();
    await abrirVendas(page);
    await page.locator('#sale-code').fill(m);
    await expect(page.getByText('Nenhum produto com saldo tem esse nome ou código.')).toBeVisible();
});
