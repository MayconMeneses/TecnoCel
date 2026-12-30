import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-119: os quadros do resumo do mes abrem a lista que forma o numero. D-120: desconto na venda, com o preco travado.
const semRolagem = (page) => page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
const QUADROS = { received: 'recebidos', completed: 'concluidos', delivered: 'entregues', revenue: 'faturamento', sales: 'vendas', credit_received: 'fiado', total_revenue: 'receita', receivable: 'a-receber' };

async function cadastrar(page, nome, preco) {
    await abrir(page, '/estoque/novo');
    await page.getByLabel('Acessório', { exact: true }).check();
    await page.getByLabel(/^Nome/).fill(nome);
    await page.getByLabel(/^Quantidade/).first().fill('3');
    await page.getByLabel(/^Custo/).fill('90,00');
    await page.getByLabel(/^Preço/).fill(preco);
    await page.getByRole('button', { name: /Cadastrar|Salvar/ }).first().click();
    await expect(page).toHaveURL(/estoque\/[0-9a-f-]{36}/);
}

for (const [largura, altura] of [[320, 640], [390, 844], [1366, 768]]) {
    test(`desconto na venda e resumo clicavel em ${largura} px`, async ({ page }) => {
        test.slow();
        await page.setViewportSize({ width: largura, height: altura });
        const nome = `Caixa de som ${largura}x${String(Date.now()).slice(-6)}`;
        await cadastrar(page, nome, '200,00');

        await abrirVendas(page);
        await page.locator('#sale-code').fill(nome);
        await page.getByRole('list', { name: 'Produtos para vender' }).getByRole('listitem').filter({ hasText: nome }).getByRole('button', { name: /^Pôr/ }).click();
        await expect(page.locator('#cart-preco-0')).toHaveValue('200,00');
        await expect(page.locator('#cart-preco-0')).not.toBeEditable();
        await page.getByRole('button', { name: 'Dar desconto' }).click();
        await page.locator('#cart-desconto').fill('250');
        await expect(page.getByText('O desconto precisa ser menor que o valor da venda.')).toBeVisible();
        await page.locator('#cart-desconto').fill('40,00');
        await expect(page.locator('[data-cart-valor]')).toHaveText('R$ 200,00');
        await expect(page.locator('[data-cart-desconto]')).toHaveText('R$ 40,00');
        await expect(page.locator('[data-cart-total]')).toHaveText('R$ 160,00');
        await expect(page.locator('[data-barra-receber]')).toContainText('R$ 160,00');
        expect(await semRolagem(page)).toBe(true);
        await page.locator('[data-desconto]').scrollIntoViewIfNeeded();
        await page.screenshot({ path: `out/capturas/desconto-${largura}.png` });
        await page.getByLabel('%, em porcentagem').check();
        await expect(page.locator('#cart-desconto')).toHaveValue('');
        await page.locator('#cart-desconto').fill('20');
        await expect(page.locator('[data-cart-total]')).toHaveText('R$ 160,00');
        await page.getByRole('button', { name: 'Finalizar venda' }).click();
        await expect(page.getByText('Desconto: R$ 40,00.')).toBeVisible();
        await expect(page.getByRole('listitem').filter({ hasText: nome }).locator('[data-venda-desconto]')).toContainText('Valor R$ 200,00 · Desconto R$ 40,00 · dado por');

        await abrir(page, '/painel');
        await page.locator('[data-painel-mes]').scrollIntoViewIfNeeded();
        await page.screenshot({ path: `out/capturas/resumo-${largura}.png` });
        for (const [chave, quadro] of Object.entries(QUADROS)) {
            await abrir(page, '/painel');
            const valor = (await page.locator(`[data-mes="${chave}"]`).innerText()).trim();
            const caixa = page.locator('.resumo-abre > div').filter({ has: page.locator(`[data-mes="${chave}"]`) });
            expect((await caixa.boundingBox()).height).toBeGreaterThanOrEqual(43.5);
            // Toque no numero, longe do texto do link: o quadro inteiro abre a lista.
            await page.locator(`[data-mes="${chave}"]`).scrollIntoViewIfNeeded();
            const visivel = await page.locator(`[data-mes="${chave}"]`).boundingBox();
            await page.mouse.click(visivel.x + 8, visivel.y + visivel.height / 2);
            await expect(page).toHaveURL(new RegExp(`/resumo/${quadro}\\?mes=\\d{4}-\\d{2}$`));
            await expect(page.locator('[data-detalhe-total]')).toHaveText(valor);
            expect(await semRolagem(page)).toBe(true);
        }
        await abrir(page, '/resumo/vendas');
        const linha = page.locator('[data-detalhe] li').filter({ hasText: nome });
        await expect(linha).toContainText('R$ 160,00');
        await page.screenshot({ path: `out/capturas/detalhe-vendas-${largura}.png` });
        await linha.getByRole('link').click();
        await expect(page.locator('li:target')).toContainText(nome);
        await expect(page.locator('li:target')).toBeInViewport();

        await abrir(page, '/relatorios');
        await expect(page.locator('[data-ind="discounts"]')).toContainText('R$');
        await page.locator('[data-ind="discounts"]').scrollIntoViewIfNeeded();
        await page.screenshot({ path: `out/capturas/relatorio-desconto-${largura}.png` });
        expect(await semRolagem(page)).toBe(true);
    });
}
