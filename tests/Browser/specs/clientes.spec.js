import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Lote 1.6b: clientes (criar, pesquisar, editar) e dados da loja, em 375 e 1280 px, sem rolagem horizontal,
// com alvos de 44 px e zero violacao de CSP (a fixture automatica falha o teste se houver alguma).
async function semRolagemHorizontal(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.body.scrollWidth <= document.documentElement.clientWidth);
}

async function alvosPequenos(page) {
    return page.evaluate(() => {
        const pequenos = [];
        for (const el of document.querySelectorAll('a:not(.pular), button, input:not([type=hidden]):not([type=checkbox])')) {
            const r = el.getBoundingClientRect();
            if (r.width === 0 || r.height === 0) continue;
            if (r.width < 43.5 || r.height < 43.5) pequenos.push(`${el.tagName.toLowerCase()} "${(el.textContent || el.id).trim().slice(0, 30)}" ${Math.round(r.width)}x${Math.round(r.height)}`);
        }

        return pequenos;
    });
}

async function conferir(page, rotulo) {
    expect(await semRolagemHorizontal(page), `rolagem horizontal em ${rotulo}`).toBe(true);
    expect(await alvosPequenos(page), `alvos pequenos em ${rotulo}`).toEqual([]);
}

for (const largura of [375, 1280]) {
    test(`clientes em ${largura}px: cadastrar, avisar duplicado, pesquisar e editar`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        const marca = `Nav${largura}x${Date.now()}`;
        const fim = String(Date.now()).slice(-4);
        const telefone = `(85) 9${String(largura).padEnd(4, '0')}-${fim}`;

        await abrir(page, '/clientes/novo');
        await expect(page.getByRole('heading', { name: 'Cadastrar cliente' })).toBeVisible();
        await conferir(page, 'formulario');
        await page.getByLabel('Nome', { exact: true }).fill(`Maria ${marca}`);
        await page.getByLabel('Telefone com DDD').fill(telefone);
        await page.getByLabel('Observações (opcional). Não registre senhas.').fill('<b>negrito?</b> cliente de teste');
        await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
        await expect(page.getByRole('heading', { name: `Maria ${marca}` })).toBeVisible();
        await expect(page.getByText('Cliente cadastrado.')).toBeVisible();
        await expect(page.getByText('<b>negrito?</b> cliente de teste')).toBeVisible();
        await expect(page.getByText('Nenhuma ordem de serviço ainda.')).toBeVisible();
        await conferir(page, 'detalhe');

        // Mesmo telefone: aviso de possivel duplicado, sem bloquear.
        await abrir(page, '/clientes/novo');
        await page.getByLabel('Nome', { exact: true }).fill(`Outra ${marca}`);
        await page.getByLabel('Telefone com DDD').fill(telefone);
        await expect(page.getByText('Possível cliente repetido')).toBeVisible();
        await expect(page.getByRole('link', { name: `Maria ${marca}` })).toBeVisible();
        await conferir(page, 'formulario com aviso');
        await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
        await expect(page.getByRole('heading', { name: `Outra ${marca}` })).toBeVisible();

        await abrir(page, '/clientes');
        await page.getByLabel('Pesquisar por nome ou telefone').fill(marca);
        await expect(page.locator('li.cartao')).toHaveCount(2);
        await page.getByLabel('Pesquisar por nome ou telefone').fill(`Maria ${marca}`);
        await expect(page.locator('li.cartao')).toHaveCount(1);
        await conferir(page, 'lista');

        await page.locator('li.cartao').getByRole('link', { name: `Maria ${marca}` }).click();
        await page.getByRole('link', { name: 'Editar cliente' }).click();
        await expect(page.getByRole('heading', { name: 'Editar cliente' })).toBeVisible();
        await page.getByLabel('Nome', { exact: true }).fill(`Maria Editada ${marca}`);
        await page.getByRole('button', { name: 'Salvar alterações' }).click();
        await expect(page.getByRole('heading', { name: `Maria Editada ${marca}` })).toBeVisible();
        await expect(page.getByText('Cliente atualizado.')).toBeVisible();
    });

    test(`dados da loja em ${largura}px: salvar nome fantasia`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        await abrir(page, '/loja/dados');
        await expect(page.getByRole('heading', { name: 'Dados da loja' })).toBeVisible();
        await conferir(page, 'dados da loja');
        await page.getByLabel('Nome fantasia').fill(`Loja Navegador ${largura}`);
        await page.getByRole('button', { name: 'Salvar dados da loja' }).click();
        await expect(page.getByText('Dados da loja salvos.')).toBeVisible();
    });
}
