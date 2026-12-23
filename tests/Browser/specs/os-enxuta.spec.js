import { abrir, alvosPequenos, semRolagemHorizontal } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';
import { osAprovada } from '../helpers/fluxo.js';

// D-105: menos campos e menos passos na OS. O que saiu da vista continua a um toque, e nada e gravado sem escolha.

async function conferir(page, rotulo) {
    expect(await semRolagemHorizontal(page), `rolagem horizontal em ${rotulo}`).toBe(true);
    expect(await alvosPequenos(page), `alvos pequenos em ${rotulo}`).toEqual([]);
}

for (const largura of [375, 1280]) {
    test(`abrir a ordem em ${largura}px: cliente novo na propria tela e aparelho so pela pesquisa`, async ({ page }) => {
        page.on('dialog', (d) => d.accept());
        await page.setViewportSize({ width: largura, height: 900 });
        const nome = `Cliente Enxuto ${largura}x${Date.now()}`;
        await abrir(page, '/ordens/nova');
        await page.getByLabel('Pesquisar cliente por nome ou telefone').fill(nome);
        await expect(page.getByText('Nenhum cliente encontrado para essa pesquisa.')).toBeVisible();
        await page.getByRole('button', { name: 'Cliente novo' }).click();
        const novo = page.locator('[data-cliente-novo]');
        await expect(novo.getByLabel('Nome')).toHaveValue(nome);
        await novo.getByLabel('Telefone com DDD').fill(`(85) 9${String(largura).padEnd(4, '7')}-${String(Date.now()).slice(-4)}`);
        await conferir(page, 'cliente novo');
        await page.screenshot({ path: `./out/capturas/enxuta-cliente-${largura}.png`, fullPage: true });
        await novo.getByRole('button', { name: 'Continuar para o aparelho' }).click();

        // Marca e modelo nao ficam a vista; o toque no resultado basta.
        await expect(page.getByLabel('Pesquisar marca e modelo')).toBeVisible();
        await expect(page.getByLabel('Marca', { exact: true })).toHaveCount(0);
        await expect(page.locator('[data-fotos-recebimento]')).toBeHidden();
        await expect(page.locator('[data-entrega-combinada]')).toBeHidden();
        await page.getByLabel('Pesquisar marca e modelo').fill('a15 samsung');
        await page.locator('.aparelho-resultados').getByRole('button', { name: 'Samsung Galaxy A15', exact: true }).click();
        await expect(page.locator('[data-aparelho-escolhido]')).toHaveText('Aparelho: Samsung Galaxy A15');
        await conferir(page, 'abertura');
        await page.screenshot({ path: `./out/capturas/enxuta-abertura-${largura}.png`, fullPage: true });

        // "Mais detalhes" aberto continua aberto, com o que foi escrito, quando outra parte da tela atualiza.
        await page.getByText('Mais detalhes (opcional)').click();
        await page.getByLabel('Cor', { exact: true }).fill('Preto');
        await page.getByLabel('Aparelho entregue desbloqueado').check();
        await expect(page.getByLabel('Aparelho entregue desbloqueado')).toBeChecked();
        await expect(page.getByLabel('Cor', { exact: true })).toBeVisible();
        await expect(page.getByLabel('Cor', { exact: true })).toHaveValue('Preto');

        await page.getByLabel('Defeito informado pelo cliente').fill('Nao carrega');
        await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
        await expect(page.getByText('Status: Recebido')).toBeVisible();
        await expect(page.getByText('Samsung Galaxy A15').first()).toBeVisible();

        // Motivo: so aparece ao tocar em uma acao que exige motivo, e sem ele nada acontece.
        await expect(page.locator('[data-execution]').getByLabel('Motivo', { exact: true })).toHaveCount(0);
        await page.locator('[data-execution] [data-action]', { hasText: 'Cancelar' }).click();
        await expect(page.locator('[data-execution]').getByLabel('Motivo', { exact: true })).toBeVisible();
        await page.getByRole('button', { name: 'Confirmar: Cancelar' }).click();
        await expect(page.locator('[data-execution] .erro')).toBeVisible();
        await conferir(page, 'motivo');
        await page.screenshot({ path: `./out/capturas/enxuta-motivo-${largura}.png`, fullPage: true });
        await page.locator('[data-execution]').getByLabel('Motivo', { exact: true }).fill('Cliente desistiu');
        await page.getByRole('button', { name: 'Confirmar: Cancelar' }).click();
        await expect(page.getByText('Status: Cancelad')).toBeVisible();
    });

    test(`receber e entregar em ${largura}px: nome e valor ja preenchidos; sem forma escolhida nada e gravado`, async ({ page }) => {
        page.on('dialog', (d) => d.accept());
        await page.setViewportSize({ width: largura, height: 900 });
        const marca = `Enx${largura}x${String(Date.now()).slice(-7)}`;
        await osAprovada(page, marca, '300,00');
        await page.getByRole('button', { name: 'Concluir serviço' }).click();
        await expect(page.getByText('Status: Pronto para retirada')).toBeVisible();

        const entrega = page.locator('[data-delivery]');
        await expect(entrega.getByLabel('Quem retirou o aparelho')).toHaveValue(`Cliente ${marca}`);
        await expect(entrega.getByLabel('Valor recebido (R$)')).toHaveValue('300,00');
        await expect(page.locator('[data-payment-form]')).toBeHidden();
        await entrega.getByRole('button', { name: 'Receber e registrar entrega' }).click();
        await expect(entrega.getByText('Escolha a forma de pagamento.')).toBeVisible();
        await expect(page.getByText('Status: Pronto para retirada')).toBeVisible();

        await entrega.getByLabel('Forma de pagamento').selectOption('cash');
        await expect(entrega.getByLabel('Valor que o cliente entregou (R$)')).toBeVisible();
        await expect(entrega.getByText('Escolha a forma de pagamento.')).toHaveCount(0);
        await conferir(page, 'receber e entregar');
        await page.screenshot({ path: `./out/capturas/enxuta-entrega-${largura}.png`, fullPage: true });
        await entrega.getByRole('button', { name: 'Receber e registrar entrega' }).click();
        await expect(page.getByText('Entrega registrada. Pagamento registrado.')).toBeVisible();
        await expect(page.locator('[data-received]')).toHaveText('R$ 300,00');
        await expect(page.locator('[data-receivable]')).toHaveText('R$ 0,00');
    });
}
