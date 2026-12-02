import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-61 a D-64 no navegador: painel em cartoes, menu com a tela atual em pilula, botao de perigo vermelho, aro de
// "enviando" no botao que disparou o envio e a sugestao de digitacao na venda. Zero violacao de CSP (fixture).
test('painel: saudacao, cartoes e atalhos abrem as telas certas; menu marca a tela atual', async ({ page }) => {
    await abrir(page, '/painel');
    await expect(page.locator('.painel-saudacao strong')).toContainText('Bem-vindo,');
    await expect(page.locator('.acao-principal')).toHaveCount(2);
    const atual = page.locator('.menu-principal a[aria-current="page"]');
    await expect(atual).toHaveText('Painel');
    expect(await atual.evaluate((el) => getComputedStyle(el).backgroundImage)).toContain('linear-gradient');

    for (const [nome, caminho, menu] of [['Nova venda', '/vendas', 'Vendas'], ['Peças e aparelhos', '/estoque', 'Vendas'], ['Registrar despesa', '/despesas', 'Despesas']]) {
        await abrir(page, '/painel');
        await page.locator('.atalhos a, .acoes-principais a').filter({ hasText: nome }).click();
        await expect(page).toHaveURL(new RegExp(`${caminho}$`));
        await expect(page.locator('.menu-principal a[aria-current="page"]')).toHaveText(menu);
    }
});

test('botao de perigo e vermelho e enche no toque; ferramenta e suave', async ({ page }) => {
    await abrir(page, '/vendas');
    const camera = page.locator('.botao-camera.suave').first();
    await expect(camera).toBeVisible();
    expect(await camera.evaluate((el) => getComputedStyle(el).borderTopColor)).toBe('rgba(0, 0, 0, 0)');

    await abrir(page, '/relatorios');
    await expect(page.getByRole('link', { name: 'Exportar CSV' })).toHaveClass(/suave/);

    // Administrador com verificacao em duas etapas (onboarding): o botao de desativar e de perigo; so passa o mouse.
    await abrir(page, '/conta/seguranca');
    const perigo = page.getByRole('button', { name: 'Desativar verificação em duas etapas' });
    await expect(perigo).toBeVisible();
    expect(await perigo.evaluate((el) => getComputedStyle(el).color)).toBe('rgb(156, 28, 28)');
    await perigo.hover();
    await expect.poll(() => perigo.evaluate((el) => getComputedStyle(el).backgroundColor)).toBe('rgb(156, 28, 28)');
    expect(await perigo.evaluate((el) => getComputedStyle(el).color)).toBe('rgb(255, 255, 255)');
});

test('o botao que disparou o envio mostra o aro girando ate o servidor responder', async ({ page }) => {
    await abrir(page, '/vendas');
    await page.getByLabel('Aparelho', { exact: true }).check();
    let liberar;
    const espera = new Promise((r) => { liberar = r; });
    await page.route('**/update', async (rota) => { await espera; await rota.continue(); });
    const botao = page.getByRole('button', { name: 'Adicionar ao carrinho' });
    await botao.click();
    await expect(botao).toHaveAttribute('data-loading', /.*/);
    expect(await botao.evaluate((el) => getComputedStyle(el, '::before').animationName)).toBe('girar');
    liberar();
    await expect(botao).not.toHaveAttribute('data-loading', /.*/);
});

test('venda: pesquisa com erro de digitacao mostra a forma certa e o toque mostra os modelos', async ({ page }) => {
    await abrir(page, '/vendas');
    await page.getByLabel('Aparelho', { exact: true }).check();
    await page.getByLabel('Pesquisar marca e modelo').fill('motorla g54');
    const sugestao = page.locator('[data-sugestao]').getByRole('button', { name: 'Motorola G54' });
    await expect(sugestao).toBeVisible();
    await sugestao.click();
    await page.locator('.aparelho-resultados').getByRole('button', { name: 'Motorola Moto G54 5G' }).click();
    await expect(page.getByLabel('Marca', { exact: true })).toHaveValue('Motorola');
    await expect(page.getByLabel('Modelo', { exact: true })).toHaveValue('Moto G54 5G');
});
