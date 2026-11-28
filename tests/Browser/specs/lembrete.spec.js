import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-68: o lembrete de fechamento do mes aparece ao lado do titulo do painel e o "x" fecha (some ao recarregar).
test('lembrete de fechamento do mes ao lado do titulo do painel, e o x fecha', async ({ page }) => {
    await abrir(page, '/painel');
    const lembrete = page.locator('[data-lembrete-fechamento]');
    await expect(lembrete).toBeVisible();
    await expect(lembrete).toContainText('Fechamento do mês');
    // Ao lado do titulo no computador: mesma linha do "Painel".
    const titulo = await page.getByRole('heading', { level: 1, name: 'Painel' }).boundingBox();
    const caixa = await lembrete.boundingBox();
    expect(Math.abs((caixa.y + caixa.height / 2) - (titulo.y + titulo.height / 2))).toBeLessThan(40);
    await page.screenshot({ path: './out/capturas/lembrete-fechamento.png' });
    // No celular: sem rolagem horizontal e o X com 44 px.
    await page.setViewportSize({ width: 375, height: 800 });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    const x = await page.getByRole('button', { name: 'Fechar o lembrete de fechamento do mês' }).boundingBox();
    expect(Math.min(x.width, x.height)).toBeGreaterThanOrEqual(43.5);
    await page.screenshot({ path: './out/capturas/lembrete-fechamento-375.png' });
    await page.setViewportSize({ width: 1280, height: 800 });
    await lembrete.getByRole('link', { name: 'Ver o relatório' }).click();
    await expect(page).toHaveURL(/\/relatorios\?ano=\d{4}&mes=\d{1,2}$/);
    await abrir(page, '/painel');
    await page.getByRole('button', { name: 'Fechar o lembrete de fechamento do mês' }).click();
    await expect(page).toHaveURL(/\/painel$/);
    await expect(page.locator('[data-lembrete-fechamento]')).toHaveCount(0);
    await page.reload();
    await expect(page.locator('[data-lembrete-fechamento]')).toHaveCount(0);
});
