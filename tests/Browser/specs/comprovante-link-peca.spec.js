import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-99 a D-102 no navegador, em 375 e 1280 px: comprovante de entrada assinado na tela, link do cliente aberto sem
// login, peca do estoque usada no custo da OS e a logo livre do botao de tema. Zero violacao de CSP (fixture).
async function conferir(page, area, rotulo) {
    const r = await page.evaluate((a) => ({
        rola: document.documentElement.scrollWidth > document.documentElement.clientWidth,
        pequenos: [...document.querySelectorAll(`${a} a, ${a} button, ${a} input:not([type=hidden]), ${a} select, ${a} summary`)].map((el) => [el, el.getBoundingClientRect()])
            .filter(([, c]) => c.width > 0 && (c.width < 43.5 || c.height < 43.5)).map(([el, c]) => `${el.tagName} ${(el.textContent || el.id).trim().slice(0, 25)} ${Math.round(c.width)}x${Math.round(c.height)}`),
    }), area);
    expect(r, rotulo).toEqual({ rola: false, pequenos: [] });
}

const foto = (page, nome, opcoes = {}) => page.screenshot({ path: `./out/capturas/${nome}.png`, ...opcoes });

for (const largura of [375, 1280]) {
    test(`comprovante assinado, link do cliente e peca do estoque em ${largura}px`, async ({ page, browser, baseURL }) => {
        test.slow();
        await page.setViewportSize({ width: largura, height: 800 });
        const marca = `${largura}x${String(Date.now()).slice(-6)}`;
        const peca = `Tela ${marca}`;

        // Peca no estoque com custo.
        await abrir(page, '/estoque/novo');
        await page.getByLabel('Peça', { exact: true }).check();
        await page.getByLabel('Nome do item').fill(peca);
        await page.getByLabel('Quantidade que entra').fill('3');
        await page.getByLabel(/^Custo/).first().fill('80,00');
        await page.getByRole('button', { name: 'Cadastrar item' }).click();
        await expect(page.locator('[data-saldo]').first()).toHaveText('3');
        const urlDaPeca = page.url();

        // OS aberta.
        await abrir(page, '/clientes/novo');
        await page.getByLabel('Nome', { exact: true }).fill(`Cliente Sigiloso ${marca}`);
        await page.getByLabel('Telefone com DDD').fill(`(85) 9${String(largura).padEnd(4, '4')}-${String(Date.now()).slice(-4)}`);
        await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
        await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
        await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
        await page.getByLabel('Marca', { exact: true }).fill('Samsung');
        await page.getByLabel('Modelo', { exact: true }).fill('A15');
        await page.getByLabel('Defeito informado pelo cliente').fill('Defeito reservado');
        await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
        await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();

        // Comprovante: salvar em branco e recusado; limpar funciona; assinado guarda e o quadro some.
        const bloco = page.locator('[data-comprovante]');
        await bloco.getByText('Colher a assinatura do cliente na tela').click();
        await expect(bloco.getByLabel('Nome de quem assina')).toHaveValue(`Cliente Sigiloso ${marca}`);
        await conferir(page, '[data-comprovante]', 'comprovante aberto');
        await bloco.getByRole('button', { name: 'Salvar assinatura' }).click();
        await expect(bloco.getByRole('alert')).toContainText('Peça ao cliente para assinar');
        const quadro = bloco.locator('canvas');
        const assinar = async () => {
            await quadro.scrollIntoViewIfNeeded();
            const c = await quadro.boundingBox();
            await page.mouse.move(c.x + c.width * 0.15, c.y + c.height * 0.7);
            await page.mouse.down();
            for (const [x, y] of [[0.3, 0.2], [0.4, 0.8], [0.55, 0.3], [0.7, 0.7], [0.85, 0.4]]) await page.mouse.move(c.x + c.width * x, c.y + c.height * y, { steps: 6 });
            await page.mouse.up();
        };
        const campo = bloco.locator('[data-assinatura-valor]');
        await assinar();
        await expect(bloco.getByRole('alert'), 'o aviso some depois de assinar').toBeHidden();
        expect(await campo.inputValue()).toMatch(/^data:image\/png;base64,/);
        await bloco.getByRole('button', { name: 'Limpar' }).click();
        await expect(campo).toHaveValue('');
        await assinar();
        await bloco.scrollIntoViewIfNeeded();
        await foto(page, `comprovante-assinando-${largura}`);
        await bloco.getByRole('button', { name: 'Salvar assinatura' }).click();
        await expect(bloco.locator('[data-assinado]')).toContainText(`Cliente Sigiloso ${marca}`);
        await expect(quadro).toHaveCount(0);
        const pdf = await page.request.get(await bloco.locator('[data-comprovante-imprimir]').getAttribute('href'));
        expect(pdf.status()).toBe(200);
        expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-');

        // Link: cria, abre em outro navegador sem sessao e cancela.
        const link = page.locator('[data-acompanhar]');
        await link.getByRole('button', { name: 'Criar link para o cliente' }).click();
        const endereco = await link.getByLabel('Endereço para enviar').inputValue();
        expect(endereco).toMatch(/\/acompanhar\/[\w-]{43}$/);
        await expect(link.getByRole('link', { name: 'Enviar pelo WhatsApp' })).toHaveAttribute('href', /^https:\/\/wa\.me\/55859\d{8}\?text=/);
        await link.getByRole('button', { name: 'Copiar link' }).click();
        await expect(link.locator('[data-copiar-aviso]')).not.toBeEmpty();
        await conferir(page, '[data-acompanhar]', 'bloco do link');
        const caminho = new URL(endereco).pathname;
        for (const tema of ['light', 'dark']) {
            const fora = await browser.newContext({ baseURL, storageState: { cookies: [], origins: [] }, viewport: { width: largura, height: 800 }, colorScheme: tema });
            const cliente = await fora.newPage();
            const erros = [];
            cliente.on('console', (m) => m.type() === 'error' && erros.push(m.text()));
            const r = await cliente.goto(caminho);
            expect(r.status()).toBe(200);
            await expect(cliente.getByText('Aparelho recebido').first()).toBeVisible();
            await expect(cliente.locator('body')).not.toContainText('Sigiloso');
            await expect(cliente.locator('body')).not.toContainText('reservado');
            await conferir(cliente, 'body', `pagina do cliente (${tema})`);
            expect(await fora.cookies()).toEqual([]);
            expect(erros).toEqual([]);
            await foto(cliente, `acompanhar-${largura}-${tema}`, { fullPage: true });
            await fora.close();
        }
        page.once('dialog', (d) => d.accept());
        await link.getByRole('button', { name: 'Cancelar link' }).click();
        await expect(link.getByText('Link cancelado')).toBeVisible();
        expect((await page.request.get(caminho)).status()).toBe(404);

        // Peca do estoque no custo da OS: baixa 2 e volta quando anula.
        await page.getByText('Ver ajustes de cobrança e custos').click();
        const custos = page.locator('[data-costs]');
        const opcao = await custos.locator('#cost-stock option').filter({ hasText: peca }).getAttribute('value');
        await custos.getByLabel('Peça do estoque (opcional)').selectOption(opcao);
        await expect(custos.getByLabel('Descrição')).toHaveCount(0);
        await custos.getByLabel('Quantidade').fill('2');
        await custos.scrollIntoViewIfNeeded();
        await foto(page, `custo-do-estoque-${largura}`);
        await custos.getByRole('button', { name: 'Lançar custo' }).click();
        await expect(custos.getByText('A peça saiu do estoque')).toBeVisible();
        await expect(custos.locator('[data-costs-total]')).toContainText('160,00');
        await conferir(page, '[data-costs]', 'custos');
        const os = page.url();
        await abrir(page, new URL(urlDaPeca).pathname);
        await expect(page.locator('[data-saldo]').first()).toHaveText('1');
        await expect(page.locator('[data-stock-history]')).toContainText('Usado em conserto');
        await abrir(page, new URL(os).pathname);
        await page.getByText('Ver ajustes de cobrança e custos').click();
        await custos.getByLabel('Motivo da anulação').fill('Peça errada');
        page.once('dialog', (d) => d.accept());
        await custos.getByRole('button', { name: 'Anular' }).click();
        await expect(custos.getByText('A peça voltou ao estoque')).toBeVisible();
        await abrir(page, new URL(urlDaPeca).pathname);
        await expect(page.locator('[data-saldo]').first()).toHaveText('3');
    });
}

for (const largura of [320, 375, 1024, 1280]) {
    test(`a logo fica livre dos botoes da barra em ${largura}px, nos dois temas`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        await abrir(page, '/painel');
        const logo = await page.locator('[data-logo]').boundingBox();
        for (const alvo of ['[data-tema-alternar]', '[data-menu-toggle]']) {
            const b = await page.locator(alvo).boundingBox();
            if (b) expect(logo.x + logo.width, `logo e ${alvo}`).toBeLessThanOrEqual(b.x);
        }
        expect(logo.width, 'logo legivel').toBeGreaterThanOrEqual(80);
        await foto(page, `barra-${largura}`);
        if (largura < 640) {
            await page.locator('[data-menu-toggle]').click();
            await foto(page, `barra-aberta-${largura}`);
        }
    });
}

test.describe('no celular, com o dedo', () => {
    test.use({ viewport: { width: 375, height: 800 }, hasTouch: true, isMobile: true });

    test('o cliente assina com o dedo e a tela nao rola junto', async ({ page }) => {
        await abrir(page, '/clientes/novo');
        await page.getByLabel('Nome', { exact: true }).fill(`Cliente Dedo ${Date.now()}`);
        await page.getByLabel('Telefone com DDD').fill(`(85) 96666-${String(Date.now()).slice(-4)}`);
        await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
        await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
        await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
        await page.getByLabel('Marca', { exact: true }).fill('Samsung');
        await page.getByLabel('Modelo', { exact: true }).fill('A15');
        await page.getByLabel('Defeito informado pelo cliente').fill('Tela');
        await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
        const bloco = page.locator('[data-comprovante]');
        await bloco.getByText('Colher a assinatura do cliente na tela').tap();
        const quadro = bloco.locator('canvas');
        await quadro.scrollIntoViewIfNeeded();
        const c = await quadro.boundingBox();
        const antes = await page.evaluate(() => window.scrollY);
        const cdp = await page.context().newCDPSession(page);
        const toque = (type, x, y) => cdp.send('Input.dispatchTouchEvent', { type, touchPoints: type === 'touchEnd' ? [] : [{ x, y }] });
        await toque('touchStart', c.x + c.width * 0.2, c.y + c.height * 0.9);
        // Traco quase vertical: e o gesto que rolaria a pagina se o quadro nao segurasse o toque.
        for (let i = 1; i <= 12; i++) await toque('touchMove', c.x + c.width * (0.2 + i * 0.05), c.y + c.height * (0.9 - i * 0.065));
        // A mao para antes de soltar. Solto em plena velocidade, o toque seguinte nao gera o clique do botao;
        // provavelmente o Chromium o trata como "parar a rolagem". O traco e as conferencias sao os mesmos.
        await page.waitForTimeout(400);
        await toque('touchMove', c.x + c.width * 0.8, c.y + c.height * 0.12);
        await page.waitForTimeout(400);
        await toque('touchEnd');
        expect(await page.evaluate(() => window.scrollY), 'a pagina nao rola').toBe(antes);
        const tinta = await quadro.evaluate((t) => t.getContext('2d').getImageData(0, 0, t.width, t.height).data.filter((v, i) => i % 4 === 3 && v > 0).length);
        expect(tinta, 'traco inteiro, nao so um ponto').toBeGreaterThan(1500);
        await bloco.getByRole('button', { name: 'Salvar assinatura' }).tap();
        await expect(bloco.locator('[data-assinado]')).toBeVisible();
    });
});
