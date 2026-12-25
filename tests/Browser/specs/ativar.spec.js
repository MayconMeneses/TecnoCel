import { expect, test } from '@playwright/test';
import { alvosPequenos, semRolagemHorizontal } from '../helpers/app.js';

// D-109: o link leva o codigo depois do "#", que nao chega ao servidor nem fica na barra de endereco.
const CODIGO = 'A'.repeat(43);

test('criar senha: o codigo sai da barra, cabe no celular e um link que nao vale e recusado', async ({ page }) => {
    const enderecos = [];
    page.on('request', (r) => enderecos.push(r.url()));
    await page.goto(`/ativar#token=${CODIGO}`);
    await expect(page).toHaveURL(/\/ativar$/);
    await expect(page.locator('input[name=token]')).toHaveValue(CODIGO);
    expect(enderecos.filter((u) => u.includes(CODIGO) && !u.includes('#'))).toEqual([]);

    for (const largura of [320, 375, 1366]) {
        await page.setViewportSize({ width: largura, height: 800 });
        expect(await semRolagemHorizontal(page)).toBe(true);
        expect(await alvosPequenos(page)).toEqual([]);
    }
    await page.screenshot({ path: './out/capturas/ativar.png', fullPage: true });

    await page.getByLabel('Senha (mínimo de 12 caracteres)').fill('Senha-Navegador-12345!');
    await page.getByLabel('Repita a senha').fill('Senha-Navegador-12345!');
    await page.getByRole('button', { name: 'Criar senha' }).click();
    await expect(page).toHaveURL(/\/ativar$/);
    await expect(page.getByRole('alert')).toBeVisible();
});
