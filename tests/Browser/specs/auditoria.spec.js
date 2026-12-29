import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-55: tela Auditoria do administrador em 375 e 1280 px. Uma mudanca de preco no estoque aparece em "Alterações de
// cadastro" com quem fez e o antes e depois; as abas trocam a fonte; sem rolagem horizontal, alvos de 44 px e zero
// violacao de CSP (fixture automatica).
async function conferir(page, rotulo) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth), `rolagem horizontal em ${rotulo}`).toBe(true);
    const pequenos = await page.evaluate(() => [...document.querySelectorAll('main a, main button, main input:not([type=hidden]):not([type=checkbox]), main select')]
        .map((el) => [el, el.getBoundingClientRect()]).filter(([, r]) => r.width > 0 && (r.width < 43.5 || r.height < 43.5))
        .map(([el, r]) => `${el.tagName} ${(el.textContent || el.id).trim().slice(0, 25)} ${Math.round(r.width)}x${Math.round(r.height)}`));
    expect(pequenos, `alvos pequenos em ${rotulo}`).toEqual([]);
}

for (const largura of [375, 1280]) {
    test(`auditoria em ${largura}px: mudanca de preco aparece com quem fez, antes e depois`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        const nome = `Fone auditado ${String(Date.now()).slice(-6)}x${largura}`;

        await abrir(page, '/estoque/novo');
        await page.getByLabel('Acessório', { exact: true }).check();
        await page.getByLabel('Nome do item').fill(nome);
        await page.getByLabel('Quantidade que entra').fill('1');
        await page.getByLabel('Preço de venda (R$, opcional)').fill('40,00');
        await page.getByRole('button', { name: 'Cadastrar item' }).click();
        await expect(page.getByRole('heading', { name: nome })).toBeVisible();
        await page.getByText('Ver e mudar nome, preço').click();
        await page.getByLabel('Preço de venda (R$)', { exact: true }).fill('45,00');
        await page.getByRole('button', { name: 'Salvar dados do item' }).click();
        await expect(page.getByText('Dados do item salvos.')).toBeVisible();

        await abrir(page, '/auditoria');
        await expect(page.getByRole('heading', { name: 'Auditoria', exact: true })).toBeVisible();
        const linha = page.locator('[data-audit-rows] li').filter({ hasText: nome });
        await expect(linha).toContainText('Item do estoque alterado');
        await expect(linha).toContainText('preço de venda: R$ 40,00 → R$ 45,00');
        await conferir(page, 'auditoria');

        await page.locator('main').getByRole('link', { name: 'Estoque', exact: true }).click();
        await expect(page.getByRole('heading', { name: 'Estoque', exact: true })).toBeVisible();
        await expect(page.locator('[data-audit-rows] li').filter({ hasText: nome }).first()).toContainText('Entrada: +1');
        await conferir(page, 'auditoria do estoque');
    });
}
