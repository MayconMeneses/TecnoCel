import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-56: venda de aparelho pelo celular (375 px) com o cliente do cadastro; o link do termo de garantia aparece e o PDF
// baixa (application/pdf). Sem rolagem horizontal e zero violacao de CSP (fixture automatica).
test.use({ viewport: { width: 375, height: 800 } });

test('venda de aparelho gera o termo de garantia em PDF', async ({ page }) => {
    const marca = String(Date.now()).slice(-6);
    const nome = `Comprador ${marca}`;

    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(nome);
    await page.getByLabel('Telefone com DDD').fill(`(85) 98${marca.slice(0, 3)}-${marca.slice(-4)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await expect(page.getByRole('heading', { name: nome })).toBeVisible();

    await abrirVendas(page);
    await page.getByLabel('Aparelho', { exact: true }).check();
    await page.getByLabel('Marca', { exact: true }).fill('Motorola');
    await page.getByLabel('Modelo', { exact: true }).fill(`G${marca}`);
    await page.getByLabel('Seminovo', { exact: true }).check();
    await page.getByLabel('Valor do aparelho (R$)').fill('900,00');
    await page.getByRole('button', { name: 'Adicionar ao carrinho' }).click();
    await expect(page.locator('[data-cart-lines] li')).toContainText(`G${marca}`);
    await page.getByLabel('Cliente (pesquise pelo nome ou telefone)').first().fill(nome);
    await page.getByRole('button', { name: new RegExp(nome) }).first().click();
    await expect(page.locator('[data-comprador]').first()).toContainText(nome);
    await page.getByRole('button', { name: 'Finalizar venda' }).click();

    const link = page.locator('[data-termo]');
    await expect(link).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    const resposta = await page.request.get(await link.getAttribute('href'));
    expect(resposta.status()).toBe(200);
    expect(resposta.headers()['content-type']).toContain('application/pdf');
    expect((await resposta.body()).subarray(0, 5).toString()).toBe('%PDF-');
});
