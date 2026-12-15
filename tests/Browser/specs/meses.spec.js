import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Auditoria de 2026-12-10 (item 8): escolha do mes em Vendas e Despesas, no celular e no computador.
for (const [tela, rota] of [['vendas', '/vendas'], ['despesas', '/despesas']]) {
    for (const largura of [320, 375, 1366]) {
        test(`${tela}: mes anterior e volta em ${largura} px`, async ({ page }) => {
            await page.setViewportSize({ width: largura, height: 800 });
            await abrir(page, rota);
            const mes = page.locator('[data-escolher-mes]');
            const atual = await mes.getByLabel('Mês', { exact: true }).inputValue();
            await expect(mes.getByRole('button', { name: 'Próximo mês' })).toHaveCount(0);
            await mes.getByRole('button', { name: 'Mês anterior' }).click();
            await expect(mes.getByRole('button', { name: 'Próximo mês' })).toBeVisible();
            await expect(mes.getByLabel('Mês', { exact: true })).not.toHaveValue(atual);
            await mes.locator('xpath=ancestor::section').first().screenshot({ path: `./out/capturas/mes-${tela}-${largura}.png` });
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
            await mes.getByRole('button', { name: 'Próximo mês' }).click();
            await expect(mes.getByLabel('Mês', { exact: true })).toHaveValue(atual);
        });
    }
}