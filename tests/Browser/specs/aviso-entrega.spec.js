import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-77: entrega com hora marcada, faixa no topo 60 minutos antes, "estou ciente", som ligado ou desligado e o quadro.
// Zero violacao de CSP (fixture). O som e contado por um AudioContext de mentira.
const URL_AVISO = '**/ordens/entregas-proximas';

async function contarSom(page) {
    await page.addInitScript(() => {
        window.__toques = 0;
        const parametro = { value: 0, setValueAtTime() {}, exponentialRampToValueAtTime() {} };
        window.AudioContext = class {
            state = 'running';
            currentTime = 0;
            destination = {};
            resume() { return Promise.resolve(); }
            createOscillator() { return { frequency: parametro, connect: (x) => x, start() { window.__toques += 1; }, stop() {} }; }
            createGain() { return { gain: parametro, connect: (x) => x }; }
        };
    });
}
const toques = (page) => page.evaluate(() => window.__toques);

/** Troca a resposta do servidor por entregas a tantos minutos de agora. */
async function simular(page, minutos) {
    const base = Date.now();
    await page.route(URL_AVISO, (rota) => rota.fulfill({
        json: {
            agora: new Date().toISOString(),
            entregas: minutos.map((m, i) => ({ id: `sim-${i}`, protocolo: `00${i + 1}/26`, aparelho: 'Galaxy A15', cliente: 'Cliente Simulado', etapa: 'Em conserto', pronto: false, em: new Date(base + m * 60000 - 5000).toISOString(), url: '/ordens' })),
        },
    }));
}
const semRolagem = (page) => page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);

test('entrega com hora: marca na OS, a faixa avisa em outra tela, ciente encolhe e remarcar some', async ({ page }) => {
    const fim = String(Date.now()).slice(-6);
    const quando = new Date(Date.now() + 40 * 60000);
    const partes = Object.fromEntries(new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Fortaleza', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(quando).map((p) => [p.type, p.value]));
    await contarSom(page);
    await page.setViewportSize({ width: 375, height: 800 });
    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente Entrega ${fim}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 93${fim.slice(0, 3)}-${fim.slice(2, 6)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Motorola');
    await page.getByLabel('Modelo', { exact: true }).fill('Moto G54 5G');
    await page.getByLabel('Defeito informado pelo cliente').fill('Não carrega');
    await page.getByText('Mais detalhes (opcional)').click();
    await page.getByLabel('Dia da entrega').fill(`${partes.year}-${partes.month}-${partes.day}`);
    await page.getByLabel('Hora da entrega').fill(`${partes.hour}:${partes.minute}`);
    const quadro = await page.locator('[data-entrega-combinada]').boundingBox();
    expect(quadro.x + quadro.width).toBeLessThanOrEqual(360);
    await page.screenshot({ path: './out/capturas/entrega-formulario-375.png', fullPage: true });
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.locator('[data-entrega]').first()).toContainText(`às ${partes.hour}:${partes.minute}`);
    const os = page.url();

    await abrir(page, '/painel');
    const faixa = page.locator('[data-aviso-entrega]');
    await expect(faixa).toBeVisible();
    await expect(faixa).toContainText(/Entrega em (39|40) min/);
    await expect(faixa).toContainText(`Cliente Entrega ${fim}`);
    await expect(page).toHaveTitle(/^\(1\) Entrega em/);
    expect(await semRolagem(page)).toBe(true);
    await page.screenshot({ path: './out/capturas/entrega-faixa-375.png' });

    await abrir(page, '/ordens');
    const cartao = page.locator('.quadro-cartao', { hasText: `Cliente Entrega ${fim}` });
    await expect(cartao).toHaveAttribute('data-entrega', 'aviso');
    await expect(cartao).toContainText(/Entrega em (39|40) min/);

    await faixa.getByRole('button', { name: 'Estou ciente' }).click();
    await expect(faixa.locator('li.ciente')).toHaveCount(1);
    await page.reload();
    await expect(faixa.locator('li.ciente')).toHaveCount(1);
    await expect(page).not.toHaveTitle(/^\(1\)/);

    await page.goto(os);
    await page.getByText('Remarcar a entrega').click();
    await page.getByLabel('Dia da entrega').fill('');
    await page.getByLabel('Hora da entrega (opcional)').fill('');
    await page.getByRole('button', { name: 'Salvar entrega' }).click();
    await expect(page.getByText('Entrega desmarcada.')).toBeVisible();
    await expect(faixa).toBeHidden();
});

test('niveis: laranja a 60, vermelha a 15 e atrasada; toca uma vez por nivel e respeita o som desligado', async ({ page }) => {
    await contarSom(page);
    await page.setViewportSize({ width: 375, height: 800 });
    await simular(page, [61]);
    await abrir(page, '/painel');
    const faixa = page.locator('[data-aviso-entrega]');
    await page.waitForTimeout(500);
    await expect(faixa).toBeHidden();
    expect(await toques(page)).toBe(0);

    await page.unroute(URL_AVISO);
    await simular(page, [50, 10, -20]);
    await page.reload();
    // No celular, uma entrega por vez, para a faixa nao tomar a tela.
    await expect(faixa.locator('li')).toHaveCount(1);
    await expect(faixa).toContainText('E mais 2');
    expect((await faixa.boundingBox()).height).toBeLessThanOrEqual(230);
    expect(await toques(page)).toBeGreaterThan(0);
    expect(await semRolagem(page)).toBe(true);
    for (const botao of await faixa.getByRole('button').all()) expect((await botao.boundingBox()).height).toBeGreaterThanOrEqual(44);
    await page.screenshot({ path: './out/capturas/entrega-niveis-375.png' });

    // No computador, presa no alto da coluna do conteudo, sem cobrir o menu nem o conteudo, tambem depois de rolar.
    await page.setViewportSize({ width: 1366, height: 768 });
    await expect(faixa.locator('li')).toHaveCount(3);
    const caixa = await faixa.boundingBox();
    expect(caixa.y).toBeGreaterThanOrEqual(0);
    expect(caixa.y).toBeLessThanOrEqual(1);
    expect(caixa.x).toBeGreaterThanOrEqual(238);
    expect(caixa.width).toBeGreaterThan(1000);
    await expect.poll(async () => (await page.locator('#conteudo').boundingBox()).y).toBeGreaterThanOrEqual(Math.floor(caixa.height));
    await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
    await expect.poll(async () => Math.round((await faixa.boundingBox()).y)).toBe(0);
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(faixa.locator('li').nth(0)).toContainText('Entrega atrasada há 20 min');
    await expect(faixa.locator('li').nth(1)).toHaveAttribute('data-nivel', 'urgente');
    await expect(faixa.locator('li').nth(2)).toHaveAttribute('data-nivel', 'aviso');
    await page.screenshot({ path: './out/capturas/entrega-niveis-1366.png' });

    // Trocar de tela nao toca de novo.
    await abrir(page, '/ordens');
    await expect(faixa).toBeVisible();
    expect(await toques(page)).toBe(0);

    // Sem som: a escolha vale nas outras telas e a faixa nova aparece calada.
    await page.getByLabel('Avisar das entregas com som').uncheck();
    await page.unroute(URL_AVISO);
    await simular(page, [30]);
    await abrir(page, '/painel');
    await expect(faixa).toContainText('Entrega em 30 min');
    await expect(faixa.getByLabel('Avisar com som')).not.toBeChecked();
    expect(await toques(page)).toBe(0);

    // Ligar de novo toca uma amostra.
    await faixa.getByLabel('Avisar com som').check();
    expect(await toques(page)).toBeGreaterThan(0);
});
