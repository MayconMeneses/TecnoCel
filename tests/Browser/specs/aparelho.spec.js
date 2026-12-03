import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-61: escolha do aparelho no cadastro do estoque, na venda e na OS. Tipo, pesquisa por marca e modelo, escolha do
// resultado e so as capacidades daquele modelo; relogio sem IMEI. Em 375 e 1280 px: sem rolagem horizontal, alvos de
// 44 px e zero violacao de CSP (fixture automatica).
async function conferir(page, rotulo) {
    const largura = await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
    expect(largura, `rolagem horizontal em ${rotulo}`).toBe(true);
    const pequenos = await page.evaluate(() => [...document.querySelectorAll('[data-escolha-aparelho] button, [data-escolha-aparelho] input:not([type=radio]), [data-escolha-aparelho] label:has(input[type=radio])')]
        .map((el) => [el, el.getBoundingClientRect()]).filter(([, r]) => r.width > 0 && (r.width < 43.5 || r.height < 43.5))
        .map(([el, r]) => `${el.tagName} ${(el.textContent || el.id).trim().slice(0, 25)} ${Math.round(r.width)}x${Math.round(r.height)}`));
    expect(pequenos, `alvos pequenos em ${rotulo}`).toEqual([]);
}

for (const largura of [375, 1280]) {
    test(`escolha do aparelho em ${largura}px: pesquisar, escolher e ver so as capacidades do modelo`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        await abrir(page, '/estoque/novo');
        await page.getByLabel('Aparelho', { exact: true }).check();
        await expect(page.getByText('Tipo do aparelho')).toBeVisible();

        // Erro de digitacao: aparece a forma certa; tocar nela mostra os modelos.
        await page.getByLabel('Pesquisar marca e modelo').fill('samsumg galxy a15');
        const sugestao = page.locator('[data-sugestao]').getByRole('button', { name: 'Samsung Galaxy A15', exact: true });
        await expect(sugestao).toBeVisible();
        await conferir(page, 'sugestao');
        await sugestao.click();
        await expect(page.getByLabel('Pesquisar marca e modelo')).toHaveValue('Samsung Galaxy A15');
        await expect(page.locator('.aparelho-resultados').getByRole('button', { name: 'Samsung Galaxy A15', exact: true })).toBeVisible();

        await page.getByLabel('Pesquisar marca e modelo').fill('a15 samsung');
        const resultado = page.locator('.aparelho-resultados').getByRole('button', { name: 'Samsung Galaxy A15', exact: true });
        await expect(resultado).toBeVisible();
        await conferir(page, 'resultados da pesquisa');
        await resultado.click();
        await expect(page.getByLabel('Marca', { exact: true })).toHaveValue('Samsung');
        await expect(page.getByLabel('Modelo', { exact: true })).toHaveValue('Galaxy A15');
        const capacidades = page.locator('[data-capacidades] label');
        await expect(capacidades).toHaveText(['128 GB', '256 GB']);
        await page.getByLabel('256 GB', { exact: true }).check();
        await expect(page.getByLabel('Armazenamento (opcional)')).toHaveValue('256 GB');
        await conferir(page, 'capacidades');

        // Relogio: limpa a escolha, esconde o IMEI e a pesquisa traz so relogios.
        await page.getByLabel('Relógio inteligente', { exact: true }).check();
        await expect(page.getByLabel('Marca', { exact: true })).toHaveValue('');
        await expect(page.getByLabel('IMEI (opcional)')).toHaveCount(0);
        await page.getByLabel('Pesquisar marca e modelo').fill('galaxy watch7');
        await expect(page.locator('.aparelho-resultados').getByRole('button')).toHaveText(['Samsung Galaxy Watch7']);
        await conferir(page, 'relogio');
    });
}

// Dono (2026-11-27): marca e modelo que nao existem entram sozinhos na lista ao salvar, e aparecem na venda e na OS.
test('marca e modelo novos, salvos no estoque, aparecem na pesquisa e nas listas da venda e da OS', async ({ page }) => {
    const fim = String(Date.now()).slice(-6);
    const marca = `Marcanova${fim}`;
    const modelo = `Modelo X${fim}`;
    await abrir(page, '/estoque/novo');
    await page.getByLabel('Aparelho', { exact: true }).check();
    await page.getByLabel('Pesquisar marca e modelo').fill(marca);
    await expect(page.getByText('Nenhum modelo na lista')).toBeVisible();
    await page.getByLabel('Marca', { exact: true }).fill(marca);
    await page.getByLabel('Modelo', { exact: true }).fill(modelo);
    await page.getByLabel('Novo', { exact: true }).check();
    await page.getByRole('button', { name: 'Cadastrar item' }).click();
    await expect(page.getByRole('heading', { name: new RegExp(modelo) })).toBeVisible();

    await abrirVendas(page);
    await page.getByLabel('Aparelho', { exact: true }).check();
    await page.getByLabel('Pesquisar marca e modelo').fill(modelo.toLowerCase());
    await expect(page.locator('.aparelho-resultados').getByRole('button', { name: `${marca} ${modelo}`, exact: true })).toBeVisible();
    await expect(page.locator(`datalist option[value="${marca}"]`)).toHaveCount(1);
    await page.getByLabel('Marca', { exact: true }).fill(marca);
    await expect(page.locator(`datalist option[value="${modelo}"]`)).toHaveCount(1);

    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente Catalogo ${fim}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 95${fim.slice(0, 3)}-${fim.slice(2, 6)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByLabel('Pesquisar marca e modelo').fill(marca);
    await expect(page.locator('.aparelho-resultados').getByRole('button', { name: `${marca} ${modelo}`, exact: true })).toBeVisible();
});
