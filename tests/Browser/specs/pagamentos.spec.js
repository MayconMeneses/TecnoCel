import { abrir, abrirVendas } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-67: tela Pagamentos. Cadastra a maquininha com as taxas e o Pix da loja; a previa do QR aparece. Em 375 px, sem
// rolagem horizontal. Zero violacao de CSP (fixture).
test('Pagamentos: cadastra a maquininha com as taxas e o Pix com a previa do QR', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 800 });
    await abrir(page, '/loja/pagamentos');
    await expect(page.getByRole('heading', { level: 1, name: 'Pagamentos' })).toBeVisible();

    const nome = `Ton ${String(Date.now()).slice(-5)}`;
    await page.getByRole('button', { name: 'Cadastrar maquininha' }).click();
    await page.getByLabel('Nome da maquininha').fill(nome);
    await page.getByLabel('Empresa').fill('Ton');
    await page.getByLabel('Modelo (opcional)').fill('T2');
    await page.getByLabel('Taxa do débito (%, vazio se não aceita)').fill('1,99');
    await page.getByLabel('1x', { exact: true }).fill('4,98');
    await page.getByLabel('3x', { exact: true }).fill('11,28');
    await page.getByRole('button', { name: 'Salvar maquininha' }).click();
    await expect(page.locator(`[data-maquininha="${nome}"]`)).toContainText('crédito até 3x');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);

    // D-67 (2026-12-20): o tipo da chave decide o formato gravado (celular com +55, e-mail em minusculas).
    await page.getByLabel('Tipo da chave').selectOption('email');
    await page.getByLabel('Chave Pix').fill('Loja@Navegador.test');
    await page.getByLabel('Nome do recebedor (até 25 letras)').fill('Loja Navegador');
    await page.getByLabel('Cidade (até 15 letras)').fill('Fortaleza');
    await page.getByRole('button', { name: 'Salvar Pix' }).click();
    await expect(page.getByText('Pix salvo.')).toBeVisible();
    await expect(page.getByLabel('Chave Pix')).toHaveValue('loja@navegador.test');
    const previa = page.locator('[data-pix-previa] img');
    await expect(previa).toBeVisible();
    expect(await previa.evaluate((img) => img.naturalWidth > 0)).toBe(true);
});

// D-67: venda no balcao com o bloco de pagamento. Credito: parcelas da tabela e total a passar (admin ve a taxa);
// Pix: QR com o valor e copia e cola; dinheiro: troco. A venda gravada mostra o valor do preco.
test('Venda: credito mostra as parcelas da maquininha, Pix gera o QR com o valor e dinheiro calcula o troco', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 800 });
    await abrir(page, '/loja/pagamentos');
    const nome = `Balcao ${String(Date.now()).slice(-5)}`;
    await page.getByRole('button', { name: 'Cadastrar maquininha' }).click();
    await page.getByLabel('Nome da maquininha').fill(nome);
    await page.getByLabel('Empresa').fill('Ton');
    await page.getByLabel('Taxa do débito (%, vazio se não aceita)').fill('1,99');
    await page.getByLabel('1x', { exact: true }).fill('4,98');
    await page.getByLabel('3x', { exact: true }).fill('5,09');
    await page.getByRole('button', { name: 'Salvar maquininha' }).click();
    await expect(page.locator(`[data-maquininha="${nome}"]`)).toBeVisible();

    await abrirVendas(page);
    await page.getByLabel('Descrição').fill('Capinha navegador');
    await page.getByLabel('Preço de venda, cada (R$)').fill('100,00');
    await page.getByRole('button', { name: 'Adicionar ao carrinho' }).click();
    await expect(page.locator('[data-cart-total]')).toHaveText('R$ 100,00');
    await page.getByLabel('Cartão de crédito').check();
    await page.getByLabel('Maquininha').selectOption({ label: nome });
    const parcelas = page.locator('[data-parcelas]');
    await expect(parcelas).toContainText('1x de R$ 35,13 + 2x de R$ 35,12');
    await parcelas.getByLabel(/1x de R\$ 35,13/).check();
    await expect(page.locator('[data-passar-maquininha]')).toContainText('R$ 105,37');
    await expect(page.locator('[data-taxa-loja]')).toContainText('a loja recebe R$ 100,01');
    await page.locator('[data-pagamento-cartao]').screenshot({ path: './out/capturas/venda-credito-375.png' });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);

    await page.getByLabel('Pix', { exact: true }).check();
    const qr = page.locator('[data-pagamento-pix] img');
    await expect(qr).toBeVisible();
    expect(await qr.evaluate((img) => img.naturalWidth > 0)).toBe(true);
    await expect(page.locator('[data-pix-copia]')).toHaveValue(/5406100\.00/);
    await page.locator('[data-pagamento-pix]').screenshot({ path: './out/capturas/venda-pix-375.png' });

    await page.getByLabel('Dinheiro', { exact: true }).check();
    await page.getByLabel('Valor que o cliente entregou (R$)').fill('150,00');
    await page.getByLabel('Valor que o cliente entregou (R$)').blur();
    await expect(page.locator('[data-troco]')).toContainText('R$ 50,00');
    await page.locator('[data-pagamento-dinheiro]').screenshot({ path: './out/capturas/venda-dinheiro-375.png' });
    await page.getByRole('button', { name: 'Finalizar venda' }).click();
    await expect(page.getByText('Venda registrada: 1 item, R$ 100,00.')).toBeVisible();
    // A lista do mes mostra o que foi recebido e o troco; o relatorio tem o bloco do cartao.
    const resumo = page.locator('[data-pagamento-resumo]', { hasText: 'Recebido R$ 150,00 · troco R$ 50,00' }).first();
    await expect(resumo).toBeVisible();
    await resumo.locator('xpath=ancestor::li').screenshot({ path: './out/capturas/venda-lista-resumo-375.png' });

    await page.getByLabel('Descrição').fill('Capinha credito');
    await page.getByLabel('Preço de venda, cada (R$)').fill('100,00');
    await page.getByRole('button', { name: 'Adicionar ao carrinho' }).click();
    await expect(page.locator('[data-cart-total]')).toHaveText('R$ 100,00');
    await page.getByLabel('Cartão de crédito').check();
    await page.getByLabel('Maquininha').selectOption({ label: nome });
    await page.locator('[data-parcelas]').getByLabel(/1x de R\$ 35,13/).check();
    await page.getByRole('button', { name: 'Finalizar venda' }).click();
    await expect(page.locator('[data-pagamento-resumo]', { hasText: '3x no cartão: R$ 105,37' }).first()).toContainText('taxa estimada da maquininha R$ 5,36');

    await abrir(page, '/relatorios');
    const cartao = page.locator('[data-ind="card_surcharge"]');
    await expect(cartao).toBeVisible();
    await expect(page.locator('[data-ind="card_fee"]')).toBeVisible();
    await cartao.locator('xpath=ancestor::div[2]').screenshot({ path: './out/capturas/relatorio-cartao-375.png' });
});
