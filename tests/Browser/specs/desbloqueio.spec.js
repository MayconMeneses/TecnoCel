import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-70: a senha de desbloqueio aparece no formulario so quando o cliente informa; na OS, o administrador toca em
// "Ver senha" e ela aparece so naquela resposta. Em 375 px, sem rolagem horizontal. Zero violacao de CSP (fixture).
test('senha de desbloqueio: campo so com "cliente informou", guardada e vista pelo administrador', async ({ page }) => {
    const fim = String(Date.now()).slice(-6);
    await page.setViewportSize({ width: 375, height: 800 });
    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente Senha ${fim}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 94${fim.slice(0, 3)}-${fim.slice(2, 6)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Motorola');
    await page.getByLabel('Modelo', { exact: true }).fill('Moto G54 5G');
    await page.getByLabel('Defeito informado pelo cliente').fill('Não carrega');

    await expect(page.locator('[data-campo-desbloqueio]')).toHaveCount(0);
    await page.getByLabel('Cliente informou o desbloqueio').check();
    const campo = page.getByLabel('Senha ou padrão de desbloqueio (opcional)');
    await expect(campo).toBeVisible();
    await campo.fill('1-4-7-8-9');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();

    const quadro = page.locator('[data-unlock-secret]');
    await expect(quadro).toContainText('Senha de desbloqueio');
    await expect(quadro).not.toContainText('1-4-7-8-9');
    await quadro.getByRole('button', { name: 'Ver senha' }).click();
    await expect(quadro.locator('[data-senha-vista]')).toHaveText('1-4-7-8-9');
    await page.reload();
    await expect(page.locator('[data-unlock-secret]')).not.toContainText('1-4-7-8-9');
});
