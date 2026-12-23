import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Lote 2.1: abrir OS a partir do cliente, ver o detalhe, listar e pesquisar, em 375 e 1280 px, sem rolagem horizontal,
// com alvos de 44 px e zero violacao de CSP (a fixture automatica falha o teste se houver alguma).
async function semRolagemHorizontal(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.body.scrollWidth <= document.documentElement.clientWidth);
}

async function alvosPequenos(page) {
    return page.evaluate(() => {
        const pequenos = [];
        for (const el of document.querySelectorAll('a:not(.pular), button, input:not([type=hidden]):not([type=checkbox]), select')) {
            // D-39: botao de escolha dentro da etiqueta: o alvo de toque e a etiqueta inteira, entao mede-se ela.
            const alvo = el.matches('input[type=radio]') && el.closest('label') ? el.closest('label') : el;
            const r = alvo.getBoundingClientRect();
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
    test(`ordens em ${largura}px: abrir pelo cliente, ver o detalhe, listar e pesquisar`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        const marca = `Os${largura}x${Date.now()}`;
        const nome = `Cliente ${marca}`;
        const fim = String(Date.now()).slice(-4);

        await abrir(page, '/clientes/novo');
        await page.getByLabel('Nome', { exact: true }).fill(nome);
        await page.getByLabel('Telefone com DDD').fill(`(85) 9${String(largura).padEnd(4, '1')}-${fim}`);
        await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
        await expect(page.getByRole('heading', { name: nome })).toBeVisible();
        await expect(page.getByText('Nenhuma ordem de serviço ainda.')).toBeVisible();

        await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
        await expect(page.getByRole('heading', { name: 'Abrir ordem de serviço' })).toBeVisible();
        await conferir(page, 'formulario');
        await expect(page.locator('input[type=password]')).toHaveCount(0);

        // IMEI invalido: erro junto do campo, nada gravado.
        await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
        await page.getByLabel('Marca', { exact: true }).fill('Samsung');
        await page.getByLabel('Modelo', { exact: true }).fill(`Galaxy <b>${marca}</b>`);
        // D-39: o IMEI fica em "Mais detalhes (opcional)", recolhido.
        await page.getByText('Mais detalhes (opcional)').click();
        await page.getByLabel('IMEI (15 dígitos)').fill('123456789012345');
        await page.getByLabel('Defeito informado pelo cliente').fill('Tela quebrada <script>1</script>');
        await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
        await expect(page.getByText('O IMEI deve ter 15 dígitos e dígito verificador válido.')).toBeVisible();
        await conferir(page, 'formulario com erro');

        // O erro reabre o "Mais detalhes" para mostrar onde corrigir.
        await page.getByLabel('IMEI (15 dígitos)').fill('490154203237518');
        await page.getByLabel('Aparelho entregue desbloqueado').check();
        await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
        await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();
        await expect(page.getByText(/Ordem de serviço \d{3,}\/\d{2} aberta\./)).toBeVisible();
        await expect(page.getByText(`Samsung Galaxy <b>${marca}</b>`)).toBeVisible();
        await expect(page.getByText('Status: Recebido')).toBeVisible();
        // D-49: dados completos e historico ficam recolhidos; abrem ao tocar.
        await expect(page.getByText('Aparelho entregue desbloqueado')).toBeHidden();
        await page.getByText('Ver dados completos do cliente e do aparelho').click();
        await expect(page.getByText('Aparelho entregue desbloqueado')).toBeVisible();
        // Lote 2.2: linha do tempo somente leitura; sem transicoes ainda mostra so o recebimento.
        await page.getByText('Ver histórico').click();
        await expect(page.getByRole('heading', { name: 'Histórico' })).toBeVisible();
        await expect(page.locator('[data-timeline] li')).toHaveCount(1);
        await expect(page.locator('[data-timeline] li').first()).toContainText('Recebida');
        await expect(page.locator('[data-timeline] button, [data-timeline] input, [data-timeline] a')).toHaveCount(0);
        await conferir(page, 'detalhe da OS');

        // D-47: /ordens abre no quadro; a OS nova esta em Pendentes. A lista fica em "Ver em lista".
        await abrir(page, '/ordens');
        await expect(page.locator('[data-quadro]')).toBeVisible();
        await expect(page.locator('[data-coluna="pendentes"]')).toContainText(nome);
        await conferir(page, 'quadro de ordens');
        await page.getByRole('link', { name: 'Ver em lista' }).click();
        await page.getByLabel('Pesquisar por protocolo, cliente ou IMEI').fill(nome);
        await expect(page.locator('li.cartao')).toHaveCount(1);
        await expect(page.locator('li.cartao')).toContainText(`Cliente: ${nome}`);
        await conferir(page, 'lista de ordens');
        await page.getByLabel('Status').selectOption('entregue');
        await expect(page.getByText('Nenhuma ordem de serviço encontrada')).toBeVisible();
        await page.getByLabel('Status').selectOption('');
        await page.getByLabel('Pesquisar por protocolo, cliente ou IMEI').fill('490154203237518');
        await expect(page.locator('li.cartao').first()).toContainText('Samsung');

        // Historico na tela do cliente.
        await page.locator('li.cartao').first().getByRole('link', { name: /\d{3,}\/\d{2}/ }).click();
        await page.getByRole('link', { name: nome }).click();
        await expect(page.getByRole('heading', { name: nome })).toBeVisible();
        await expect(page.getByRole('link', { name: /\d{3,}\/\d{2}/ })).toBeVisible();
        await conferir(page, 'cliente com historico');
    });
}
