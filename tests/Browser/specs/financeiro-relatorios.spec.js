import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';
import { indicadores, osAprovada } from '../helpers/fluxo.js';

// Lote 6.2 (gates das Fases 3 e 5 no navegador): conserto concluido, dois pagamentos (Pix e dinheiro), entrega e o
// relatorio do mes mudando so no que aconteceu; CSV pela sessao do administrador; zero violacao de CSP em bloqueio
// (a fixture automatica falha o teste se houver alguma).
test('pagamento, entrega e relatorio do mes: cada indicador muda so no fato registrado; CSV baixa com os mesmos numeros', async ({ page }) => {
    page.on('dialog', (d) => d.accept());
    const antes = await indicadores(page);

    const marca = `Fin${Date.now()}`;
    await osAprovada(page, marca, '400,00');
    await page.getByRole('button', { name: 'Concluir serviço' }).click();
    await expect(page.getByText('Status: Pronto para retirada')).toBeVisible();

    const pagamentos = page.locator('[data-payments]');
    await pagamentos.getByText('Receber sem entregar agora').click();
    await pagamentos.getByLabel('Forma de pagamento').selectOption('pix');
    await pagamentos.getByLabel('Valor recebido (R$)').fill('150,00');
    await pagamentos.getByRole('button', { name: 'Registrar pagamento' }).click();
    await expect(pagamentos.locator('[data-received]')).toHaveText('R$ 150,00');
    await pagamentos.getByLabel('Forma de pagamento').selectOption('cash');
    await pagamentos.getByLabel('Valor recebido (R$)').fill('250,00');
    // D-67: dinheiro mostra o troco sobre o valor recebido na OS.
    await pagamentos.getByLabel('Valor que o cliente entregou (R$)').fill('300,00');
    await pagamentos.getByLabel('Valor que o cliente entregou (R$)').blur();
    await expect(pagamentos.locator('[data-troco]')).toContainText('R$ 50,00');
    await pagamentos.getByRole('button', { name: 'Registrar pagamento' }).click();
    await expect(pagamentos.locator('[data-received]')).toHaveText('R$ 400,00');
    await expect(pagamentos.locator('[data-pagamento-resumo]')).toContainText('Recebido R$ 300,00 · troco R$ 50,00');

    await page.getByLabel('Quem retirou o aparelho').fill('Maria da Silva');
    await page.getByRole('button', { name: 'Registrar entrega' }).click();
    await expect(page.getByText('Retirado por: Maria da Silva')).toBeVisible();

    // D-66: depois da entrega, o termo de garantia do conserto em PDF e a OS na aba Garantias.
    const termo = page.locator('[data-termo-conserto]');
    await expect(termo).toBeVisible();
    const pdf = await page.request.get(await termo.getAttribute('href'));
    expect(pdf.status()).toBe(200);
    expect(pdf.headers()['content-type']).toBe('application/pdf');
    const corpo = await pdf.body();
    expect(corpo.subarray(0, 4).toString()).toBe('%PDF');
    (await import('node:fs')).writeFileSync('./out/termo-conserto.pdf', corpo);
    const protocolo = (await page.getByRole('heading', { level: 1 }).textContent()).match(/\d{3,}\/\d{2}/)[0];
    await abrir(page, '/garantias');
    await page.getByLabel('Pesquisar garantia').fill(protocolo);
    await expect(page.locator('[data-garantia]')).toHaveCount(1);
    await expect(page.locator(`[data-garantia="${protocolo}"]`)).toContainText(`Cliente ${marca}`);
    await page.getByLabel('Pesquisar garantia').fill(`cliente ${marca.toLowerCase()}`);
    await expect(page.locator(`[data-garantia="${protocolo}"]`)).toBeVisible();

    const depois = await indicadores(page);
    const variacao = Object.fromEntries(Object.keys(depois).map((k) => [k, depois[k] - (antes[k] ?? 0)]).filter(([, v]) => v !== 0));
    expect(variacao).toEqual({
        received: 1, delivered: 1, completed: 1, customers: 1,
        revenue: 40000, gross_result: 40000, pix: 15000, cash: 25000, charged: 40000,
        // D-42: receita total e lucro liquido acompanham o faturamento das OS (sem vendas nem despesas neste fluxo).
        total_revenue: 40000, net_result: 40000,
    });

    // CSV pela mesma sessao (a loja/dados confirma a senha se a confirmacao venceu).
    const href = await page.getByRole('link', { name: 'Exportar CSV' }).getAttribute('href');
    await abrir(page, '/loja/dados');
    const csv = await page.request.get(href);
    expect(csv.status()).toBe(200);
    expect(csv.headers()['content-type']).toContain('text/csv');
    expect(csv.headers()['content-disposition']).toMatch(/attachment; filename="?relatorio-\d{4}-\d{2}\.csv/);
    const texto = await csv.text();
    expect(texto).toContain(`Faturamento`);
    expect(texto).toContain((depois.revenue / 100).toFixed(2).replace('.', ','));
});

test('relatorio em 375 px: sem rolagem horizontal e periodo invalido mostra a mensagem sem numeros', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 900 });
    await abrir(page, '/relatorios');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);

    // Ano fora de 2000-2999 o proprio navegador barra (min/max); o intervalo invertido passa e o servidor recusa.
    await page.getByLabel('Por período').check();
    await page.getByLabel('Primeiro dia').fill('2026-03-10');
    await page.getByLabel('Último dia').fill('2026-03-01');
    await page.getByRole('button', { name: 'Mostrar relatório' }).click();
    await expect(page.getByRole('alert')).toContainText('Período inválido: informe o primeiro e o último dia, nessa ordem.');
    await expect(page.locator('[data-ind]')).toHaveCount(0);
});
