import { PRODUTO, abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

const LARGURAS = [320, 375, 768, 1024, 1280, 1920];
const TELAS = ['/painel', '/usuarios', '/usuarios/novo', '/conta/seguranca', '/ordens', '/ordens/nova', '/clientes', '/vendas', '/despesas', '/relatorios', '/clientes/novo', '/estoque', '/estoque/novo', '/auditoria'];

async function semRolagemHorizontal(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.body.scrollWidth <= document.documentElement.clientWidth);
}

/** Controles visiveis com menos de 44 x 44 px (WCAG 2.5.5); o link de pular so aparece com foco e fica fora. Caixa de
 * marcar e opcao contam pelo rotulo que as envolve, que e onde se toca. */
async function alvosPequenos(page) {
    return page.evaluate(() => {
        const alvos = document.querySelectorAll('a:not(.pular), button, input:not([type=hidden]):not([type=checkbox]):not([type=radio]), label:has(input[type=checkbox]), label:has(input[type=radio])');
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
            // D-35 e D-102: do tablet para cima o menu fica sempre visivel; no celular ele abre pelo botao Menu.
            if (largura < 640) await page.locator('[data-menu-toggle]').click();
            else await expect(page.locator('[data-menu-toggle]')).toBeHidden();
            await expect(page.locator('#menu-principal')).toBeVisible();
            expect(await semRolagemHorizontal(page), 'rolagem horizontal com o menu aberto').toBe(true);
            expect(await alvosPequenos(page), 'alvos de toque pequenos').toEqual([]);
        });
    }
}

// O conteudo acompanha a tela: no computador o menu vai para a lateral e a area de trabalho usa a largura que sobra
// (antes ficava presa em 832 px no meio do monitor); no celular o menu inteiro cabe sem empurrar o painel para baixo.
for (const [largura, lateral] of [[375, false], [768, false], [1024, true], [1366, true], [1920, true]]) {
    test(`/painel em ${largura}px: menu ${lateral ? 'lateral' : 'no topo'} e conteudo na largura da tela`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 900 });
        await abrir(page, '/painel');
        if (largura < 640) {
            expect((await page.locator('#conteudo').boundingBox()).y, 'conteudo logo no alto com o menu recolhido').toBeLessThanOrEqual(80);
            await page.locator('[data-menu-toggle]').click();
        }
        const menu = await page.locator('#menu-principal').boundingBox();
        const conteudo = await page.locator('#conteudo').boundingBox();
        if (lateral) {
            expect(menu.x, 'menu na esquerda').toBeLessThan(10);
            expect(conteudo.x, 'conteudo ao lado do menu').toBeGreaterThanOrEqual(menu.x + menu.width);
            expect(conteudo.width, 'conteudo usa a largura que sobra').toBeGreaterThanOrEqual(Math.min(largura - 260, 1472) - 2);
        } else {
            expect(conteudo.y, 'conteudo abaixo do menu').toBeGreaterThanOrEqual(menu.y + menu.height);
            expect(conteudo.width, 'conteudo na largura toda').toBeGreaterThanOrEqual(largura - 2);
            // No celular o menu so ocupa a tela enquanto aberto (D-102): ate 4 linhas de icones.
            expect(menu.height, 'menu compacto').toBeLessThanOrEqual(largura < 600 ? 260 : 140);
        }
    });
}

test.describe('telas sem login', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    for (const largura of LARGURAS) {
        test(`/login em ${largura}px: sem rolagem horizontal, alvos de 44 px e sem menu`, async ({ page }) => {
            await page.setViewportSize({ width: largura, height: 800 });
            await page.goto('/login');
            await expect(page.getByRole('heading', { name: 'Entrar' })).toBeVisible();
            // D-90: as telas de entrada nao tem a barra do sistema; a marca vem na imagem do cartao.
            await expect(page.getByRole('img', { name: `${PRODUTO}, sistema de gestão` })).toBeVisible();
            await expect(page.locator('header')).toHaveCount(0);
            await expect(page.locator('#menu-principal')).toHaveCount(0);
            expect(await semRolagemHorizontal(page), 'rolagem horizontal').toBe(true);
            expect(await alvosPequenos(page), 'alvos de toque pequenos').toEqual([]);
        });
    }
});
