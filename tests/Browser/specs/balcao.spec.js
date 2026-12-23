import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-39: abrir a OS pelo celular (375 px) com o orcamento junto e a aprovacao no balcao. Inclui o envio com erro, a
// correcao e o novo envio (o mesmo padrao do teste intermitente de remover foto), sem rolagem horizontal, com as
// escolhas em botoes de 44 px e zero violacao de CSP (fixture automatica).
test.use({ viewport: { width: 375, height: 800 } });

test('abrir OS no celular com orcamento aprovado no balcao', async ({ page }) => {
    const marca = `Balcao${String(Date.now()).slice(-6)}`;
    const tecnico = `Tecnico ${marca}`;
    await abrir(page, '/usuarios/novo');
    await page.getByLabel('Nome').fill(tecnico);
    await page.getByLabel('E-mail').fill(`tec${marca.toLowerCase()}@navegador.test`);
    await page.getByLabel('Técnico').check();
    await page.getByRole('button', { name: 'Criar usuário' }).click();
    await expect(page.getByText('Usuário criado.')).toBeVisible();

    const fim = String(Date.now()).slice(-4);
    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente ${marca}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 98${fim.slice(0, 3)}-${fim}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();

    // So o essencial aparece; os opcionais ficam recolhidos.
    await expect(page.getByLabel('IMEI (15 dígitos)')).toBeHidden();
    await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Samsung');
    await page.getByLabel('Modelo', { exact: true }).fill('A54');
    await page.getByLabel('Defeito informado pelo cliente').fill('Tela trincada');
    await page.getByLabel('Lançar orçamento agora (peça e mão de obra)').check();
    await page.getByLabel('Técnico responsável').selectOption({ label: tecnico });
    await page.getByLabel('Mão de obra (serviço)').fill('Troca de tela');
    await page.getByLabel('Valor da peça (R$, opcional)').fill('abc');
    await page.getByLabel('Peça (opcional)').fill('Tela original');
    await page.getByLabel('Cliente aprovou agora, no balcão').check();

    // Envio com erro: o valor da peca e recusado e nada e gravado.
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.getByText(/Informe o preço unitário/)).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Abrir ordem de serviço' })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    const alturas = await page.locator('.opcoes-grandes label, .caixa-grande').evaluateAll((els) => els.map((e) => e.getBoundingClientRect().height));
    expect(Math.min(...alturas)).toBeGreaterThanOrEqual(43.5);

    // Correcao e novo envio: os valores digitados chegam ao servidor.
    await page.getByLabel('Valor da mão de obra (R$)').fill('90,00');
    await page.getByLabel('Valor da peça (R$, opcional)').fill('210,00');
    await page.getByLabel('Disponível: vai para o conserto').check();
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();
    await expect(page.getByText('Status: Em conserto')).toBeVisible();
    await expect(page.locator('[data-technician]')).toContainText(tecnico);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
});
