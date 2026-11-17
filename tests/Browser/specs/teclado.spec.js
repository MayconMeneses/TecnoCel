import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

/** Foco visivel (WCAG 2.4.7): contorno de pelo menos 2 px no elemento focado. */
async function focoVisivel(page) {
    return page.evaluate(() => {
        const el = document.activeElement;
        const estilo = getComputedStyle(el);

        return { nome: (el.textContent || el.id || el.tagName).trim().slice(0, 40), ok: estilo.outlineStyle !== 'none' && parseFloat(estilo.outlineWidth) >= 2 };
    });
}

test('teclado no painel (1280 px): ordem do Tab, foco visivel e link de pular', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await abrir(page, '/painel');
    const percorridos = [];
    for (let i = 0; i < 8; i++) {
        await page.keyboard.press('Tab');
        const f = await focoVisivel(page);
        expect(f.ok, `foco invisivel em "${f.nome}"`).toBe(true);
        percorridos.push(f.nome);
    }
    expect(percorridos).toEqual(['Pular para o conteúdo', 'Painel', 'Usuários', 'Clientes', 'Ordens de serviço', 'Dados da loja', 'Segurança da conta', 'Sair']);

    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Tab');
    await page.keyboard.press('Enter');
    expect(await page.evaluate(() => document.activeElement.id)).toBe('conteudo');
});

test('menu no celular (375 px) abre e fecha pelo teclado e devolve o foco', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 800 });
    await abrir(page, '/painel');
    const botao = page.locator('[data-menu-toggle]');
    await page.keyboard.press('Tab');
    await page.keyboard.press('Tab');
    await expect(botao).toBeFocused();
    expect((await focoVisivel(page)).ok).toBe(true);
    await page.keyboard.press('Enter');
    await expect(botao).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Painel' })).toBeFocused();
    expect((await focoVisivel(page)).ok).toBe(true);
    await page.keyboard.press('Escape');
    await expect(botao).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator('#menu-principal')).toBeHidden();
    await expect(botao).toBeFocused();
});

test.describe('formulario de login', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('Tab percorre e-mail, senha e Entrar com foco visivel e rotulos associados', async ({ page }) => {
        await page.goto('/login');
        await expect(page.getByLabel('E-mail')).toBeVisible();
        await expect(page.getByLabel('Senha')).toBeVisible();
        const nomes = [];
        for (let i = 0; i < 3; i++) {
            const f = await focoVisivel(page);
            expect(f.ok, `foco invisivel em "${f.nome}"`).toBe(true);
            nomes.push(await page.evaluate(() => document.activeElement.id || document.activeElement.textContent.trim()));
            await page.keyboard.press('Tab');
        }
        expect(nomes).toEqual(expect.arrayContaining(['email', 'password', 'Entrar']));
    });
});
