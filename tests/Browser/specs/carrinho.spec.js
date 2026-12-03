import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-74: toda venda pelo carrinho, no celular (375 px). O cliente leva um celular digitado, uma capinha e dois
// pendrives: tudo entra no carrinho e sai numa venda so, com um pagamento e o termo de garantia do celular. Sem
// rolagem horizontal; zero violacao de CSP (fixture automatica).
test.use({ viewport: { width: 375, height: 800 } });

test('celular, capinha e pendrive numa venda so, com um pagamento', async ({ page }) => {
    const marca = String(Date.now()).slice(-6);
    const nome = `Carrinho ${marca}`;

    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(nome);
    await page.getByLabel('Telefone com DDD').fill(`(85) 96${marca.slice(0, 3)}-${marca.slice(-4)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await expect(page.getByRole('heading', { name: nome })).toBeVisible();

    await abrirVendas(page);
    await expect(page.getByRole('button', { name: 'Registrar venda' })).toHaveCount(0);
    const adicionar = page.getByRole('button', { name: 'Adicionar ao carrinho' });

    await page.getByLabel('Aparelho', { exact: true }).check();
    await page.getByLabel('Marca', { exact: true }).fill('Motorola');
    await page.getByLabel('Modelo', { exact: true }).fill(`G${marca}`);
    await page.getByLabel('Novo', { exact: true }).check();
    await page.getByLabel('Valor do aparelho (R$)').fill('1.200,00');
    await adicionar.click();
    await expect(page.locator('[data-cart-lines] li')).toHaveCount(1);

    await page.getByLabel('Acessório', { exact: true }).check();
    await page.getByLabel('Descrição').fill(`Capinha ${marca}`);
    await page.getByLabel('Preço de venda, cada (R$)').fill('35,00');
    await adicionar.click();
    await expect(page.locator('[data-cart-lines] li')).toHaveCount(2);

    await page.getByLabel('Descrição').fill(`Pendrive ${marca}`);
    await page.locator('#sale-quantity').fill('2');
    await page.getByLabel('Preço de venda, cada (R$)').fill('40,00');
    await adicionar.click();
    await expect(page.locator('[data-cart-lines] li')).toHaveCount(3);
    await expect(page.locator('[data-cart-total]')).toHaveText('R$ 1.315,00');

    const carrinho = page.locator('[data-carrinho]');
    await carrinho.getByLabel('Cliente (pesquise pelo nome ou telefone)').fill(nome);
    await carrinho.getByRole('button', { name: new RegExp(nome) }).first().click();
    await carrinho.getByLabel('Pix', { exact: true }).check();
    await page.locator('[data-cart-lines]').screenshot({ path: './out/capturas/carrinho-misto-375.png' });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    await page.getByRole('button', { name: 'Finalizar venda' }).click();

    await expect(page.getByText('Venda registrada: 3 itens, R$ 1.315,00.')).toBeVisible();
    await expect(page.locator('[data-termo]')).toHaveCount(1);
    await expect(page.locator('[data-carrinho-vazio]')).toBeVisible();
    await expect(page.getByText(`2 × Pendrive ${marca}`)).toBeVisible();
    await expect(page.getByText(`1 × Capinha ${marca}`)).toBeVisible();
    await page.locator('[data-carrinho]').screenshot({ path: './out/capturas/carrinho-finalizado-375.png' });
});

// D-75: o carrinho fica guardado ao sair da tela e ao recarregar; "Tirar" vale para a volta; "Desistir da venda"
// pede confirmacao e esvazia.
test('sair da tela e voltar mantem o carrinho; desistir esvazia', async ({ page }) => {
    const marca = String(Date.now()).slice(-6);
    const linhas = page.locator('[data-cart-lines] li');
    const adicionar = page.getByRole('button', { name: 'Adicionar ao carrinho' });

    await abrirVendas(page);
    await page.getByLabel('Acessório', { exact: true }).check();
    for (const [nome, preco] of [[`Guardada ${marca}`, '30,00'], [`Tirada ${marca}`, '15,00']]) {
        await page.getByLabel('Descrição').fill(nome);
        await page.getByLabel('Preço de venda, cada (R$)').fill(preco);
        await adicionar.click();
        await expect(page.getByText(nome)).toBeVisible();
    }
    const antes = await linhas.count();

    await abrir(page, '/painel');
    await abrir(page, '/vendas');
    await expect(linhas).toHaveCount(antes);
    await expect(page.getByText(`Guardada ${marca}`)).toBeVisible();

    await page.getByRole('button', { name: `Tirar Tirada ${marca} do carrinho` }).click();
    await expect(page.getByText(`Tirada ${marca}`)).toHaveCount(0);
    await page.reload();
    await expect(linhas).toHaveCount(antes - 1);
    await expect(page.getByText(`Guardada ${marca}`)).toBeVisible();
    await expect(page.getByText(`Tirada ${marca}`)).toHaveCount(0);
    await page.locator('[data-carrinho]').screenshot({ path: './out/capturas/carrinho-guardado-375.png' });

    page.once('dialog', (d) => d.accept());
    await page.getByRole('button', { name: 'Desistir da venda' }).click();
    await expect(page.getByText('Venda desistida: o carrinho foi esvaziado.')).toBeVisible();
    await expect(page.locator('[data-carrinho-vazio]')).toBeVisible();
    await abrir(page, '/vendas');
    await expect(page.locator('[data-carrinho-vazio]')).toBeVisible();
});
