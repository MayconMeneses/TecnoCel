import { abrir, semRolagemHorizontal } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-116: cadastrar de novo o mesmo produto mostra o que ja existe e leva para a reposicao.
test('o cadastro pergunta se e o mesmo produto e repoe o estoque', async ({ page }) => {
    const nome = `Carregador Turbo ${Date.now()}`;
    await abrir(page, '/estoque/novo');
    await page.locator('#item-name').fill(nome);
    await page.getByRole('button', { name: /^Cadastrar/ }).click();
    await expect(page.getByText('Item cadastrado com 1 em estoque.')).toBeVisible();

    await abrir(page, '/estoque/novo');
    await page.locator('#item-name').pressSequentially(nome.toLowerCase().slice(0, -1), { delay: 20 });
    const aviso = page.locator('[data-ja-cadastrado]');
    await expect(aviso).toContainText('É um destes produtos?');
    await expect(aviso).toContainText('1 em estoque');
    await page.locator('#item-name').fill(nome);
    await page.getByRole('button', { name: /^Cadastrar/ }).click();
    await expect(aviso).toContainText('É o mesmo?');
    for (const [largura, altura] of [[320, 640], [390, 844], [768, 1024], [1366, 768], [1920, 1080]]) {
        await page.setViewportSize({ width: largura, height: altura });
        expect(await semRolagemHorizontal(page), String(largura)).toBe(true);
        expect((await aviso.getByRole('link').first().boundingBox()).height).toBeGreaterThanOrEqual(43.5);
        if (largura === 390 || largura === 1366) await page.screenshot({ path: `out/ja-cadastrado-${largura}.png`, fullPage: true });
    }
    await aviso.getByRole('link').first().click();
    await expect(page.getByRole('heading', { name: nome })).toBeVisible();
    await page.locator('#entry-quantity').fill('4');
    await page.getByRole('button', { name: 'Registrar entrada' }).click();
    await expect(page.getByText('Entrada registrada.')).toBeVisible();
});
