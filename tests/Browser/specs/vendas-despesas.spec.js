import { abrir, abrirVendas, SENHA } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-42: vendas de pecas e acessorios e despesas da loja no celular (375 px): registrar, ver o total do mes, anular com
// motivo; sem rolagem horizontal, escolhas de 44 px e zero violacao de CSP (fixture automatica).
test.use({ viewport: { width: 375, height: 800 } });

async function semRolagem(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
}

test('venda e despesa pelo celular: registrar, ver no mes e anular', async ({ page }) => {
    const marca = String(Date.now()).slice(-6);

    await abrirVendas(page);
    await expect(page.getByRole('heading', { name: 'Vendas no balcão' })).toBeVisible();
    await page.getByLabel('Acessório', { exact: true }).check();
    await page.getByLabel('Descrição').fill(`Capinha ${marca}`);
    await page.getByLabel('Quantidade').fill('2');
    await page.getByLabel('Preço de venda, cada (R$)').fill('35,00');
    await page.getByLabel('Custo, cada (R$, opcional)').fill('12,00');
    // D-74: toda venda pelo carrinho: o item entra e o pagamento e um so, no fim.
    await page.getByRole('button', { name: 'Adicionar ao carrinho' }).click();
    await expect(page.locator('[data-cart-lines] li')).toContainText(`Capinha ${marca}`);
    await page.getByLabel('Pix', { exact: true }).check();
    await page.getByRole('button', { name: 'Finalizar venda' }).click();
    await expect(page.getByText('Venda registrada: 1 item, R$ 70,00.')).toBeVisible();
    await expect(page.getByText(`2 × Capinha ${marca}`)).toBeVisible();
    expect(await semRolagem(page)).toBe(true);
    const alturas = await page.locator('.opcoes-grandes label').evaluateAll((els) => els.map((e) => e.getBoundingClientRect().height));
    expect(Math.min(...alturas)).toBeGreaterThanOrEqual(43.5);

    // Anular pede senha recente (REAUTH): confirma antes, como o administrador faria ao ser pedido.
    await page.goto('/user/confirm-password');
    await page.locator('#password').fill(SENHA);
    await page.getByRole('button', { name: 'Confirmar senha' }).click();
    await page.waitForLoadState();
    await abrir(page, '/despesas');
    await page.getByLabel('Categoria', { exact: true }).selectOption('energy');
    await page.getByLabel('Descrição', { exact: true }).fill(`Luz ${marca}`);
    await page.getByLabel('Valor (R$)').fill('210,50');
    await page.getByRole('button', { name: 'Lançar despesa' }).click();
    await expect(page.getByText('Despesa lançada: R$ 210,50.')).toBeVisible();
    const item = page.locator('.lancamentos li').filter({ hasText: `Luz ${marca}` });
    await item.getByLabel('Motivo para anular').fill('Lançada em dobro');
    await item.getByRole('button', { name: 'Anular despesa' }).click();
    await expect(page.getByText('Despesa anulada.')).toBeVisible();
    await expect(page.locator('.lancamentos li.anulado').filter({ hasText: `Luz ${marca}` })).toBeVisible();
    expect(await semRolagem(page)).toBe(true);
});
