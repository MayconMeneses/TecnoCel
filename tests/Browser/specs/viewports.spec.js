import { PRODUTO, abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

const LARGURAS = [320, 375, 768, 1280, 1920];
const TELAS = ['/painel', '/usuarios', '/usuarios/novo', '/conta/seguranca'];

async function semRolagemHorizontal(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.body.scrollWidth <= document.documentElement.clientWidth);
}

/** Controles visiveis com menos de 44 x 44 px (WCAG 2.5.5); o link de pular so aparece com foco e fica fora. */
async function alvosPequenos(page) {
    return page.evaluate(() => {
        const alvos = document.querySelectorAll('a:not(.pular), button, input:not([type=hidden]):not([type=checkbox]), label:has(input[type=checkbox])');
        const pequenos = [];
        for (const el of alvos) {
            const r = el.getBoundingClientRect();
            if (r.width === 0 || r.height === 0) continue;
            if (r.width < 43.5 || r.height < 43.5) pequenos.push(`${el.tagName.toLowerCase()} "${(el.textContent || el.id).trim().slice(0, 30)}" ${Math.round(r.width)}x${Math.round(r.height)}`);
        }

        return pequenos;
    });
}

for (const largura of LARGURAS) {
    for (const tela of TELAS) {
        test(`${tela} em ${largura}px: sem rolagem horizontal e alvos de toque de 44 px`, async ({ page }) => {
            await page.setViewportSize({ width: largura, height: 800 });
            await abrir(page, tela);
            await expect(page.locator('h1')).toBeVisible();
            expect(await semRolagemHorizontal(page), 'rolagem horizontal').toBe(true);
            if (largura < 768) {
                await expect(page.locator('#menu-principal')).toBeHidden();
                await page.locator('[data-menu-toggle]').click();
                await expect(page.locator('#menu-principal')).toBeVisible();
                expect(await semRolagemHorizontal(page), 'rolagem horizontal com menu aberto').toBe(true);
            } else {
                await expect(page.locator('#menu-principal')).toBeVisible();
                await expect(page.locator('[data-menu-toggle]')).toBeHidden();
            }
            expect(await alvosPequenos(page), 'alvos de toque pequenos').toEqual([]);
        });
    }
}

test.describe('telas sem login', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    for (const largura of LARGURAS) {
        test(`/login em ${largura}px: sem rolagem horizontal, alvos de 44 px e sem menu`, async ({ page }) => {
            await page.setViewportSize({ width: largura, height: 800 });
            await page.goto('/login');
            await expect(page.getByRole('heading', { name: 'Entrar' })).toBeVisible();
            await expect(page.locator('header')).toContainText(PRODUTO);
            await expect(page.locator('#menu-principal')).toHaveCount(0);
            expect(await semRolagemHorizontal(page), 'rolagem horizontal').toBe(true);
            expect(await alvosPequenos(page), 'alvos de toque pequenos').toEqual([]);
        });
    }
});
