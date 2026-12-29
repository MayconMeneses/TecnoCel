import { expect } from '@playwright/test';
import { test } from '../helpers/fixtures.js';
import { abrir, abrirVendas, alvosPequenos, semRolagemHorizontal } from '../helpers/app.js';

// D-114: impressora de cupom e cupom da OS, com a impressora simulada.
test.describe.configure({ mode: 'serial' });

/** Impressora falsa no lugar do Web Serial: guarda os bytes que a pagina manda. */
async function impressoraFalsa(page) {
    await page.addInitScript(() => {
        window.__bytes = [];
        const porta = {
            writable: null,
            async open() { this.writable = { getWriter: () => ({ write: async (b) => { window.__bytes.push(...b); }, releaseLock() {} }) }; },
            async close() { this.writable = null; },
        };
        Object.defineProperty(navigator, 'serial', { value: { requestPort: async () => porta, getPorts: async () => [porta] }, configurable: true });
    });
}

test('liga a impressora e imprime o teste', async ({ page }) => {
    await impressoraFalsa(page);
    await abrir(page, '/loja/impressoras');
    await page.locator('#imp-nome').fill('Balcão');
    await page.locator('form', { has: page.locator('#imp-nome') }).getByRole('button', { name: /Salvar|Cadastrar/ }).click();
    await page.locator('[data-termica-ligar]').first().click();
    await expect(page.locator('[data-posto-texto]')).toContainText('pronta para imprimir');
    await page.getByRole('button', { name: 'Imprimir teste' }).click();
    await expect.poll(() => page.evaluate(() => window.__bytes.length), { timeout: 20_000 }).toBeGreaterThan(50);
    expect(await page.evaluate(() => window.__bytes.slice(0, 2))).toEqual([0x1b, 0x40]);
});

test('abrir a OS imprime o cupom do cliente; a 2a via e pedida na tela da ordem', async ({ page }) => {
    await impressoraFalsa(page);
    const texto = () => page.evaluate(() => String.fromCharCode(...window.__bytes.filter((b) => b < 127)));
    await abrir(page, '/loja/impressoras');
    await expect(page.getByLabel('Imprimir o cupom do cliente ao abrir uma ordem de serviço')).toBeChecked();
    await page.locator('[data-termica-ligar]').first().click();
    await expect(page.locator('[data-posto-texto]')).toContainText('pronta para imprimir');

    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente Cupom ${Date.now()}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 97777-${String(Date.now()).slice(-4)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Motorola');
    await page.getByLabel('Modelo', { exact: true }).fill('G54');
    await page.getByLabel('Defeito informado pelo cliente').fill('Nao liga');
    expect(await texto()).not.toContain('ORDEM DE SERVI');
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.getByText('O cupom do cliente sai na impressora do balcão.')).toBeVisible();
    await expect.poll(texto, { timeout: 30_000 }).toContain('Motorola G54');
    expect(await texto()).toContain('ACOMPANHE PELO CELULAR');

    const botao = page.getByRole('button', { name: 'Imprimir cupom do cliente' });
    for (const [largura, altura] of [[320, 640], [390, 844], [768, 1024], [1366, 768], [1920, 1080]]) {
        await page.setViewportSize({ width: largura, height: altura });
        expect(await semRolagemHorizontal(page), String(largura)).toBe(true);
        expect((await botao.boundingBox()).height).toBeGreaterThanOrEqual(43.5);
        if (largura === 320) await page.locator('[data-comprovante]').screenshot({ path: 'out/cupom-os-320.png' });
    }
    await botao.click();
    await expect(page.getByText('Cupom na fila.')).toBeVisible();
    await expect.poll(texto, { timeout: 30_000 }).toContain('2a VIA');
});

// Sem impressora marcada, as outras telas voltam a se comportar como antes.
test('desmarcar as opcoes para de imprimir sozinho', async ({ page }) => {
    await abrir(page, '/loja/impressoras');
    for (const [largura, altura] of [[320, 640], [768, 1024], [1920, 1080]]) {
        await page.setViewportSize({ width: largura, height: altura });
        expect(await semRolagemHorizontal(page), String(largura)).toBe(true);
    }
    await page.getByRole('button', { name: /^(Editar|Corrigir|Mudar)/ }).first().click();
    await page.getByLabel('Imprimir o cupom do cliente ao abrir uma ordem de serviço').uncheck();
    await page.getByLabel('Imprimir o comprovante das vendas').uncheck();
    await page.locator('form', { has: page.locator('#imp-nome') }).getByRole('button', { name: /Salvar|Cadastrar/ }).click();
    await expect(page.getByText('salva. Agora')).toBeVisible();
});
