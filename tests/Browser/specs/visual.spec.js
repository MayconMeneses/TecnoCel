import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-35 (sem-cara-de-ia): capturas do painel e das telas principais em 375, 768, 1366 e 1920 px, nos temas claro e escuro, para o
// antes e depois. As imagens vao para out/capturas (fora do Git).
const TELAS = [['painel', '/painel'], ['ordens', '/ordens'], ['clientes', '/clientes'], ['relatorios', '/relatorios'], ['vendas', '/vendas'], ['despesas', '/despesas']];

for (const tema of ['claro', 'escuro']) {
    for (const largura of [375, 768, 1366, 1920]) {
        test(`capturas no tema ${tema} em ${largura}px`, async ({ page, context, baseURL }) => {
            await context.addCookies([{ name: 'tema', value: tema, url: baseURL }]);
            await page.setViewportSize({ width: largura, height: 900 });
            for (const [nome, caminho] of TELAS) {
                await abrir(page, caminho);
                await expect(page.locator('html')).toHaveAttribute('data-tema', tema);
                await page.screenshot({ path: `./out/capturas/${nome}-${tema}-${largura}.png`, fullPage: true });
            }
        });
    }
}
