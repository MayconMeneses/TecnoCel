import { PRODUTO, abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-24/D-25 (REQ-D01..D05, QA-D01..D06). O nginx de teste serve a versao 1.0.0-browser e, com o cabecalho
// X-Teste-Deploy: v2, a versao 2.0.0-browser (a "implantacao nova"), ambas pela aplicacao real.
const V1 = '1.0.0-browser';
const V2 = '2.0.0-browser';

/** Passa a falar com a "implantacao nova" quando estado.v2 for verdadeiro; soloVersao limita ao endpoint de versao. */
async function simularDeploy(page, { soloVersao = false } = {}) {
    const estado = { v2: false };
    await page.route(soloVersao ? '**/versao' : '**/*', (rota) => {
        if (!estado.v2) return rota.continue();

        return rota.continue({ headers: { ...rota.request().headers(), 'x-teste-deploy': 'v2' } });
    });

    return estado;
}

const faixa = (page) => page.locator('[data-aviso-versao]');
const voltarAoFoco = (page) => page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));

test('QA-D01: versao igual, nenhuma faixa aparece', async ({ page }) => {
    const resposta = page.waitForResponse('**/versao');
    await abrir(page, '/painel');
    const r = await resposta;
    expect((await r.text()).trim()).toBe(V1);
    await expect(page.locator('meta[name=app-version]')).toHaveAttribute('content', V1);
    await expect(faixa(page)).toBeHidden();
});

test('QA-D05: o endpoint responde sem sessao, so com o numero da versao', async ({ playwright, baseURL }) => {
    const anonimo = await playwright.request.newContext({ baseURL });
    const r = await anonimo.get('/versao');
    expect(r.status()).toBe(200);
    expect((await r.text()).trim()).toBe(V1);
    expect(r.headers()['content-type']).toContain('text/plain');
    expect(r.headers()['cache-control']).toContain('max-age=');
    expect(r.headers()['set-cookie']).toBeUndefined();
    expect((await anonimo.post('/versao')).status()).toBe(405);
    await anonimo.dispose();
});

test('QA-D02: ao abrir com versao nova no servidor, a faixa mostra so o botao Atualizar agora', async ({ page }) => {
    const estado = await simularDeploy(page, { soloVersao: true });
    estado.v2 = true;
    await abrir(page, '/painel');
    await expect(faixa(page)).toBeVisible();
    await expect(faixa(page)).toHaveText(new RegExp(`^\\s*Nova versão do ${PRODUTO} disponível\\s+Atualizar agora\\s*$`));
    await expect(faixa(page).getByRole('button')).toHaveCount(1);
});

test('QA-D02: a checagem periodica com a aba aberta (5 min) mostra a faixa', async ({ page }) => {
    await page.clock.install();
    const estado = await simularDeploy(page);
    const primeira = page.waitForResponse('**/versao');
    await abrir(page, '/painel');
    await primeira;
    await expect(faixa(page)).toBeHidden();
    estado.v2 = true;
    await page.clock.fastForward('05:01');
    await expect(faixa(page)).toBeVisible();
});

test('QA-D02: ao voltar o foco para a aba, a faixa aparece', async ({ page }) => {
    const estado = await simularDeploy(page);
    await abrir(page, '/painel');
    await expect(faixa(page)).toBeHidden();
    estado.v2 = true;
    await voltarAoFoco(page);
    await expect(faixa(page)).toBeVisible();
});

test('QA-D03: Atualizar agora recarrega sem pedir confirmacao e a faixa some na versao nova', async ({ page }) => {
    const estado = await simularDeploy(page);
    let dialogos = 0;
    page.on('dialog', (d) => { dialogos += 1; d.dismiss(); });
    await abrir(page, '/painel');
    await page.evaluate(() => { window.__marca = 1; });
    estado.v2 = true;
    await voltarAoFoco(page);
    await expect(faixa(page)).toBeVisible();

    await Promise.all([page.waitForNavigation(), faixa(page).getByRole('button', { name: 'Atualizar agora' }).click()]);
    await expect(page.locator('meta[name=app-version]')).toHaveAttribute('content', V2);
    expect(await page.evaluate(() => window.__marca)).toBeUndefined();
    await voltarAoFoco(page);
    await expect(faixa(page)).toBeHidden();
    expect(dialogos).toBe(0);
});

test('QA-D04: com formulario alterado e nao salvo, pede confirmacao; cancelar mantem os dados', async ({ page }) => {
    const estado = await simularDeploy(page);
    const mensagens = [];
    let aceitar = false;
    page.on('dialog', (d) => { mensagens.push(d.message()); return aceitar ? d.accept() : d.dismiss(); });
    await abrir(page, '/usuarios/novo');
    await page.getByLabel('Nome').fill('Em edicao');
    await page.evaluate(() => { window.__marca = 1; });
    estado.v2 = true;
    await voltarAoFoco(page);
    await expect(faixa(page)).toBeVisible();

    await faixa(page).getByRole('button', { name: 'Atualizar agora' }).click();
    await expect.poll(() => mensagens.length).toBe(1);
    expect(mensagens[0]).toContain('alterações não salvas');
    expect(await page.evaluate(() => window.__marca)).toBe(1);
    await expect(page.getByLabel('Nome')).toHaveValue('Em edicao');

    aceitar = true;
    await Promise.all([page.waitForNavigation(), faixa(page).getByRole('button', { name: 'Atualizar agora' }).click()]);
    await expect(page.locator('meta[name=app-version]')).toHaveAttribute('content', V2);
    expect(mensagens).toHaveLength(2);
});

test('QA-D06: a faixa em 375 px nao gera rolagem, tem alvo de 44 px, foco visivel e regiao de status', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 800 });
    const estado = await simularDeploy(page);
    await abrir(page, '/painel');
    estado.v2 = true;
    await voltarAoFoco(page);
    await expect(faixa(page)).toBeVisible();

    const botao = faixa(page).getByRole('button', { name: 'Atualizar agora' });
    const caixa = await botao.boundingBox();
    expect(caixa.height).toBeGreaterThanOrEqual(43.5);
    expect(caixa.width).toBeGreaterThanOrEqual(43.5);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    await expect(page.locator('[role=status]').filter({ has: faixa(page) })).toHaveCount(1);
    await botao.focus();
    await expect(botao).toBeFocused();
    expect(await botao.evaluate((el) => parseFloat(getComputedStyle(el).outlineWidth))).toBeGreaterThanOrEqual(2);
});
