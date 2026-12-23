import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-103: aplicativo instalado aberto pelo icone com a sessao ativa mostra a abertura da marca. O Chromium de teste nao
// instala o aplicativo: o modo de janela propria (display-mode: standalone) e simulado no matchMedia.
async function comoAplicativo(page) {
    await page.addInitScript(() => {
        const original = window.matchMedia.bind(window);
        window.matchMedia = (consulta) => (consulta.includes('display-mode: standalone') ? { matches: true, media: consulta } : original(consulta));
    });
}

const abertura = (page) => page.locator('[data-abertura]');

for (const tela of [{ width: 1280, height: 800 }, { width: 375, height: 800 }]) {
    test(`aplicativo aberto pelo icone mostra a abertura e chega ao sistema (${tela.width} px)`, async ({ page }) => {
        await page.setViewportSize(tela);
        await comoAplicativo(page);
        const erros = [];
        page.on('console', (m) => m.type() === 'error' && erros.push(m.text()));
        await page.goto('/painel');
        await expect(abertura(page)).toBeVisible();
        await expect(page.locator('.abertura-marca')).toBeVisible();
        await page.waitForTimeout(2500);
        await page.screenshot({ path: `out/abertura-app-${tela.width}.png` });
        await expect(abertura(page)).toHaveCount(0, { timeout: 8000 });
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        expect(erros).toEqual([]);
    });
}

test('dentro do aplicativo, navegar e atualizar nao repetem a abertura; um toque pula', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await comoAplicativo(page);
    await page.goto('/painel');
    await abertura(page).click();
    await expect(abertura(page)).toHaveCount(0, { timeout: 1500 });
    await page.locator('#menu-principal').getByRole('link', { name: 'Clientes', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Clientes', exact: true })).toBeVisible();
    await expect(abertura(page)).toHaveCount(0);
    await page.reload();
    await expect(page.getByRole('heading', { name: 'Clientes', exact: true })).toBeVisible();
    await expect(abertura(page)).toHaveCount(0);
});

test('no navegador comum, ja logado, a abertura nao aparece', async ({ page }) => {
    await abrir(page, '/painel');
    await expect(page.locator('#molde-abertura')).toHaveCount(1);
    await expect(abertura(page)).toHaveCount(0);
});
