import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';
import { osAprovada } from '../helpers/fluxo.js';

// D-72: fiado pelo celular (375 px). Venda com parte paga e o resto fiado no nome do cliente; a aba Fiado acha o
// cliente pela pesquisa, mostra o saldo e o que ele comprou, e recebe uma parte. Sem rolagem horizontal; zero violacao
// de CSP (fixture automatica).
test.use({ viewport: { width: 375, height: 800 } });

test('venda fiada em parte, pesquisa na aba Fiado e recebimento de uma parte', async ({ page }) => {
    const marca = String(Date.now()).slice(-6);
    const nome = `Fiado ${marca}`;

    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(nome);
    await page.getByLabel('Telefone com DDD').fill(`(85) 97${marca.slice(0, 3)}-${marca.slice(-4)}`);
    // D-73: endereco opcional no cadastro; aparece na ficha e na aba Fiado.
    await page.getByLabel('Endereço (opcional)').fill('Rua das Flores, 120 - Centro');
    await page.getByRole('button', { name: 'Cadastrar cliente' }).locator('xpath=ancestor::form').screenshot({ path: './out/capturas/cliente-endereco-375.png' });
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await expect(page.getByRole('heading', { name: nome })).toBeVisible();
    await expect(page.locator('[data-endereco]')).toHaveText('Endereço: Rua das Flores, 120 - Centro');

    await abrirVendas(page);
    await page.getByLabel('Descrição').fill(`Capinha fiado ${marca}`);
    await page.getByLabel('Preço de venda, cada (R$)').fill('150,00');
    await page.locator('#sale-price').blur();
    await page.getByRole('button', { name: 'Adicionar ao carrinho' }).click();
    await expect(page.locator('[data-cart-total]')).toHaveText('R$ 150,00');
    await page.locator('[data-pagamento-fiado] input[type="checkbox"]').check();
    await page.getByLabel('Pago agora (R$)').fill('50,00');
    await page.getByLabel('Pago agora (R$)').blur();
    await expect(page.locator('[data-fica-fiado]')).toContainText('R$ 100,00');
    await page.getByLabel('Cliente (pesquise pelo nome ou telefone)').first().fill(nome);
    await page.getByRole('button', { name: new RegExp(nome) }).first().click();
    await expect(page.locator('[data-comprador]').first()).toContainText(nome);
    await page.locator('[data-pagamento-fiado]').screenshot({ path: './out/capturas/fiado-venda-375.png' });
    await page.getByRole('button', { name: 'Finalizar venda' }).click();
    await expect(page.getByText('Ficou no fiado: R$ 100,00.')).toBeVisible();

    await page.getByRole('button', { name: 'Menu', exact: true }).click(); // D-102: no celular o menu comeca recolhido
    await page.getByRole('link', { name: 'Fiado', exact: true }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Fiado' })).toBeVisible();
    await page.getByLabel('Pesquisar pelo nome').fill(nome);
    const cliente = page.locator('[data-fiado-cliente]', { hasText: nome });
    await expect(cliente).toContainText(`Capinha fiado ${marca}`);
    await expect(cliente.locator('[data-fiado-total]')).toHaveText('R$ 100,00');
    await expect(cliente.locator('[data-fiado-endereco]')).toHaveText('Endereço: Rua das Flores, 120 - Centro');
    await cliente.getByRole('button', { name: 'Receber' }).click();
    await page.getByLabel('Valor recebido (R$)').fill('40,00');
    await page.getByLabel('Dinheiro', { exact: true }).check();
    await page.getByRole('button', { name: 'Registrar recebimento' }).click();
    await expect(page.getByText('Recebido R$ 40,00.')).toBeVisible();
    await expect(cliente.locator('[data-fiado-total]')).toHaveText('R$ 60,00');
    // Historico do fiado: a compra, o pagamento com a forma; depois de quitar, a data da quitacao (em Pagos).
    await cliente.getByText('Ver histórico').click();
    const historico = cliente.locator('[data-fiado-historico]');
    await expect(historico).toContainText(`Compra: 1 × Capinha fiado ${marca} · total R$ 150,00, pago na hora R$ 50,00, no fiado R$ 100,00`);
    await expect(historico.locator('[data-evento="pagamento"]')).toContainText('Pagamento (Dinheiro)');
    await cliente.screenshot({ path: './out/capturas/fiado-aba-375.png' });
    await cliente.getByRole('button', { name: 'Receber' }).click();
    await page.getByLabel('Valor recebido (R$)').fill('60,00');
    await page.getByLabel('Dinheiro', { exact: true }).check();
    await page.getByRole('button', { name: 'Registrar recebimento' }).click();
    await expect(page.getByText('Recebido R$ 60,00.')).toBeVisible();
    await expect(page.locator('[data-fiado-cliente]', { hasText: nome })).toHaveCount(0);
    await page.getByLabel('Situação').selectOption('pagos');
    const pago = page.locator('[data-fiado-cliente]', { hasText: nome });
    await expect(pago.locator('[data-fiado-pago]')).toContainText('pago em');
    await pago.getByText('Ver histórico').click();
    await expect(pago.locator('[data-evento="quitado"]')).toContainText('Fiado quitado');
    await pago.screenshot({ path: './out/capturas/fiado-historico-375.png' });
    // D-78: estorno de um recebimento pelo historico, que fica aberto; o valor volta para o fiado.
    await pago.locator('[data-evento="pagamento"]', { hasText: 'R$ 40,00' }).getByRole('button', { name: 'Estornar', exact: true }).click();
    const estorno = pago.locator('[data-fiado-estornar]');
    await expect(estorno).toBeVisible();
    await estorno.getByLabel('Motivo do estorno').fill('Valor lançado errado');
    await pago.screenshot({ path: './out/capturas/fiado-estorno-375.png' });
    await estorno.getByRole('button', { name: 'Estornar recebimento' }).click();
    await expect(page.getByText('Recebimento de R$ 40,00 estornado. O valor voltou para o fiado.')).toBeVisible();
    await page.getByLabel('Situação').selectOption('abertos');
    await expect(cliente.locator('[data-fiado-total]')).toHaveText('R$ 40,00');
    await cliente.getByText('Ver histórico').click();
    await expect(historico.locator('[data-evento="estorno"]')).toContainText('Estorno (Dinheiro): Valor lançado errado');
    await cliente.screenshot({ path: './out/capturas/fiado-estornado-375.png' });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
});

test('OS entregue com o saldo no fiado aparece na aba Fiado com o link para receber na OS', async ({ page }) => {
    page.on('dialog', (d) => d.accept());
    const marca = `Fia${String(Date.now()).slice(-6)}`;
    await osAprovada(page, marca, '300,00');
    await page.getByRole('button', { name: 'Concluir serviço' }).click();
    await expect(page.getByText('Status: Pronto para retirada')).toBeVisible();

    await page.getByLabel('Quem retirou o aparelho').fill('Maria da Silva');
    await page.getByLabel('Entregar sem receber agora').check();
    await page.locator('[data-entrega-fiado]').check();
    await page.getByRole('button', { name: 'Registrar entrega' }).click();
    await expect(page.getByText('O saldo ficou no fiado.')).toBeVisible();

    await abrir(page, '/fiado');
    await page.getByLabel('Pesquisar pelo nome').fill(`Cliente ${marca}`);
    const cliente = page.locator('[data-fiado-cliente]', { hasText: `Cliente ${marca}` });
    await expect(cliente).toContainText('Samsung A15');
    await expect(cliente.locator('[data-fiado-total]')).toHaveText('R$ 300,00');
    await expect(cliente.getByRole('link', { name: 'Receber na ordem de serviço' })).toBeVisible();
    await cliente.getByText('Ver histórico').click();
    await expect(cliente.locator('[data-fiado-historico]')).toContainText('Entrega: OS');
});
