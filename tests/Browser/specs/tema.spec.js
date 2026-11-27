import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-35: modo claro e escuro. O botao da barra alterna, guarda a escolha e a pagina volta no mesmo tema; sem escolha,
// segue o sistema. Contraste WCAG medido de verdade (texto 4,5:1; numeros grandes 3:1) nos dois temas.
const AMOSTRAS = ['body', 'h1', '.painel-saudacao', '.painel-secao > h2', '.dica', '.botao', '.principal', '.etapa-nome',
    '.etapa-numero', '.resumo dt', '.resumo dd', '.menu-principal a', '.menu-principal a[aria-current="page"]', '.topo-loja',
    '.relatorio-cabeca h3', '.relatorio h4', '.linhas dt', '.linhas dd', '.linha-saida dd', '.tabela td', '.tabela th',
    '.quadro-abas button', '.etiqueta', '.quadro-dias', '.quadro-cartao strong', '.painel-hora', '.painel-saudacao strong',
    '.painel-loja strong', '.painel-loja p span', '.acao-principal strong', '.acao-principal > span:last-child > span', '.atalho',
    '.suave', '.perigo'];

/** Menor contraste de cada seletor: cor do texto contra o primeiro fundo opaco dos ancestrais. */
async function contrastes(page) {
    return page.evaluate((seletores) => {
        const rgb = (c) => (c.match(/[\d.]+/g) || []).map(Number);
        const lum = ([r, g, b]) => [r, g, b].map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; })
            .reduce((s, v, i) => s + v * [0.2126, 0.7152, 0.0722][i], 0);
        const fundo = (el) => {
            for (let e = el; e; e = e.parentElement) {
                const s = getComputedStyle(e);
                const c = rgb(s.backgroundColor);
                if (s.backgroundImage !== 'none' && e.matches('.topo')) return rgb(getComputedStyle(e).backgroundColor);
                if (c.length >= 3 && (c[3] === undefined || c[3] > 0.95)) return c;
            }
            return [255, 255, 255];
        };
        const saida = {};
        for (const sel of seletores) {
            for (const el of document.querySelectorAll(sel)) {
                if (!el.getClientRects().length) continue;
                const a = lum(rgb(getComputedStyle(el).color)) + 0.05;
                const b = lum(fundo(el)) + 0.05;
                const razao = Math.round((Math.max(a, b) / Math.min(a, b)) * 100) / 100;
                saida[sel] = Math.min(saida[sel] ?? 99, razao);
            }
        }
        return saida;
    }, AMOSTRAS);
}

/** Graficos (D-38): cor de cada barra, ponto e linha contra o fundo do cartao; elemento grafico pede 3:1 (WCAG 1.4.11). */
async function contrastesDosGraficos(page) {
    return page.evaluate(() => {
        const rgb = (c) => (c.match(/[\d.]+/g) || []).map(Number);
        const lum = ([r, g, b]) => [r, g, b].map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; })
            .reduce((s, v, i) => s + v * [0.2126, 0.7152, 0.0722][i], 0);
        const saida = {};
        for (const sel of ['.grafico-revenue', '.grafico-costs', '.grafico-ponto', '.grafico-linha']) {
            for (const el of document.querySelectorAll(sel)) {
                const s = getComputedStyle(el);
                const cor = rgb(sel === '.grafico-linha' ? s.stroke : s.fill);
                const a = lum(cor) + 0.05;
                const b = lum(rgb(getComputedStyle(el.closest('.cartao')).backgroundColor)) + 0.05;
                saida[sel] = Math.min(saida[sel] ?? 99, Math.round((Math.max(a, b) / Math.min(a, b)) * 100) / 100);
            }
        }
        return saida;
    });
}

function conferirGraficos(medidas, tema) {
    expect(Object.keys(medidas).length, `graficos medidos no tema ${tema}`).toBeGreaterThanOrEqual(3);
    for (const [sel, razao] of Object.entries(medidas)) {
        expect(razao, `contraste do grafico ${sel} no tema ${tema}`).toBeGreaterThanOrEqual(3);
    }
}

function conferir(medidas, tema) {
    for (const [sel, razao] of Object.entries(medidas)) {
        const minimo = sel === '.etapa-numero' ? 3 : 4.5;
        expect(razao, `contraste de ${sel} no tema ${tema}`).toBeGreaterThanOrEqual(minimo);
    }
    expect(Object.keys(medidas).length, `amostras medidas no tema ${tema}`).toBeGreaterThanOrEqual(10);
}

test('o botao alterna claro e escuro, guarda a escolha e o contraste fica AA nos dois temas', async ({ page }) => {
    await page.emulateMedia({ colorScheme: 'light' });
    await abrir(page, '/painel');
    const botao = page.locator('[data-tema-alternar]');
    await expect(botao).toHaveAttribute('aria-label', 'Ativar modo escuro');
    await expect(botao.locator('.icone-lua')).toBeVisible();
    conferir(await contrastes(page), 'claro');
    await abrir(page, '/relatorios');
    conferirGraficos(await contrastesDosGraficos(page), 'claro');
    await abrir(page, '/painel');
    const fundoClaro = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);

    await botao.click();
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'escuro');
    await expect(botao).toHaveAttribute('aria-label', 'Ativar modo claro');
    await expect(botao.locator('.icone-sol')).toBeVisible();
    await expect(botao.locator('.icone-lua')).toBeHidden();
    await expect(botao).toHaveAttribute('aria-pressed', 'true');
    expect(await page.evaluate(() => getComputedStyle(document.body).backgroundColor)).not.toBe(fundoClaro);
    conferir(await contrastes(page), 'escuro');
    await abrir(page, '/relatorios');
    conferir(await contrastes(page), 'escuro nos relatorios');
    conferirGraficos(await contrastesDosGraficos(page), 'escuro');
    await abrir(page, '/ordens');
    conferir(await contrastes(page), 'escuro no quadro de OS');
    await abrir(page, '/painel');

    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'escuro');
    await page.locator('[data-tema-alternar]').click();
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'claro');
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'claro');
});

test('sem escolha salva o sistema escuro deixa a tela escura e o botao oferece o modo claro', async ({ page, context }) => {
    await context.clearCookies({ name: 'tema' });
    await page.emulateMedia({ colorScheme: 'dark' });
    await abrir(page, '/painel');
    await expect(page.locator('html')).not.toHaveAttribute('data-tema', /.+/);
    await expect(page.locator('[data-tema-alternar]')).toHaveAttribute('aria-label', 'Ativar modo claro');
    await expect(page.locator('[data-tema-alternar] .icone-sol')).toBeVisible();
    const [r, g, b] = (await page.evaluate(() => getComputedStyle(document.body).backgroundColor)).match(/\d+/g).map(Number);
    expect(r + g + b, 'fundo escuro').toBeLessThan(150);
    conferir(await contrastes(page), 'escuro do sistema');
});
