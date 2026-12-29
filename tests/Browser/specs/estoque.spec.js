import { abrir, abrirOutroItem, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-50: estoque ao lado de Vendas. Cadastrar item com codigo de barras, vender lendo o codigo como o leitor faz
// (digita e manda Enter), ver o saldo baixar e os campos do aparelho; em 375 e 1280 px, sem rolagem horizontal, alvos
// de 44 px e zero violacao de CSP (fixture automatica).
function ean13() {
    const corpo = `0${String(Date.now()).slice(-11)}`;
    const soma = [...corpo].reverse().reduce((s, d, i) => s + Number(d) * (i % 2 === 0 ? 3 : 1), 0);

    return corpo + String((10 - (soma % 10)) % 10);
}

async function conferir(page, rotulo) {
    const largura = await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
    expect(largura, `rolagem horizontal em ${rotulo}`).toBe(true);
    const pequenos = await page.evaluate(() => [...document.querySelectorAll('main a, main button, main input:not([type=hidden]):not([type=checkbox]):not([type=radio]), main select')]
        .map((el) => [el, el.getBoundingClientRect()]).filter(([, r]) => r.width > 0 && (r.width < 43.5 || r.height < 43.5))
        .map(([el, r]) => `${el.tagName} ${(el.textContent || el.id).trim().slice(0, 25)} ${Math.round(r.width)}x${Math.round(r.height)}`));
    expect(pequenos, `alvos pequenos em ${rotulo}`).toEqual([]);
}

for (const largura of [375, 1280]) {
    test(`estoque em ${largura}px: cadastrar com codigo, vender pelo leitor e ver o saldo`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        const codigo = ean13();
        const nome = `Película ${codigo.slice(-5)}x${largura}`;

        await abrirVendas(page);
        await page.locator('.abas-paginas').getByRole('link', { name: 'Estoque', exact: true }).click();
        await expect(page.getByRole('heading', { name: 'Estoque', exact: true })).toBeVisible();
        await conferir(page, 'lista do estoque');
        await page.getByRole('link', { name: 'Cadastrar item' }).click();
        await page.getByLabel('Peça', { exact: true }).check();
        await page.getByLabel('Nome do item').fill(nome);
        // O Enter do leitor no campo do codigo nao envia o cadastro.
        await page.getByLabel('Código de barras (opcional)').pressSequentially(codigo);
        await page.getByLabel('Código de barras (opcional)').press('Enter');
        await expect(page.getByRole('heading', { name: 'Cadastrar item no estoque' })).toBeVisible();
        await page.getByLabel('Quantidade que entra').fill('3');
        await page.getByLabel('Preço de venda (R$, opcional)').fill('25,00');
        await conferir(page, 'cadastro do item');
        await page.getByRole('button', { name: 'Cadastrar item' }).click();
        await expect(page.getByRole('heading', { name: nome })).toBeVisible();
        await expect(page.locator('[data-saldo]').first()).toHaveText('3');
        await conferir(page, 'item do estoque');

        await page.locator('.abas-paginas').getByRole('link', { name: 'Vendas', exact: true }).click();
        await page.locator('[data-outro-item]').waitFor();
        await abrirOutroItem(page);
        await page.getByLabel('Código de barras ou IMEI').pressSequentially(codigo);
        await page.getByLabel('Código de barras ou IMEI').press('Enter');
        // D-53: o codigo lido vai para o carrinho; ler de novo soma 1; nada sai do estoque antes de finalizar.
        await expect(page.locator('[data-cart-lines] li')).toContainText(nome);
        await expect(page.locator('#cart-preco-0')).toHaveValue('25,00');
        await page.getByLabel('Código de barras ou IMEI').pressSequentially(codigo);
        await page.getByLabel('Código de barras ou IMEI').press('Enter');
        await expect(page.locator('#cart-qtd-0')).toHaveValue('2');
        await expect(page.locator('[data-cart-total]')).toHaveText('R$ 50,00');
        await conferir(page, 'venda pelo leitor');
        // D-67: dinheiro no carrinho mostra o troco sobre o total.
        const carrinho = page.locator('[data-carrinho]');
        await carrinho.getByLabel('Dinheiro', { exact: true }).check();
        await carrinho.getByLabel('Valor que o cliente entregou (R$)').fill('100,00');
        await carrinho.getByLabel('Valor que o cliente entregou (R$)').blur();
        await expect(carrinho.locator('[data-troco]')).toContainText('R$ 50,00');
        await page.getByRole('button', { name: 'Finalizar venda' }).click();
        await expect(page.getByText('Venda registrada: 1 item, R$ 50,00.')).toBeVisible();

        await page.getByLabel('Aparelho', { exact: true }).check();
        await expect(page.getByLabel('Marca', { exact: true })).toBeVisible();
        await expect(page.getByText('Estado do aparelho')).toBeVisible();
        await conferir(page, 'venda de aparelho');

        await page.locator('.abas-paginas').getByRole('link', { name: 'Estoque', exact: true }).click();
        await page.getByLabel('Código de barras ou IMEI').fill(codigo);
        await page.getByLabel('Código de barras ou IMEI').press('Enter');
        await expect(page.getByRole('heading', { name: nome })).toBeVisible();
        await expect(page.locator('[data-saldo]').first()).toHaveText('1');
        await expect(page.locator('[data-stock-history] li')).toHaveCount(2);
    });
}
