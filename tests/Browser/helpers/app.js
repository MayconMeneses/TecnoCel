export const SENHA = 'Senha-Navegador-12345!';
export const PRODUTO = 'Tecnocel';

/** Abre a pagina; se o servidor pedir a confirmacao da senha (acoes administrativas), confirma e segue. */
export async function abrir(page, caminho) {
    await page.goto(caminho);
    if (page.url().includes('/user/confirm-password')) {
        await page.locator('#password').fill(SENHA);
        await page.getByRole('button', { name: 'Confirmar senha' }).click();
        await page.waitForURL((url) => url.pathname === caminho);
    }
}

/**
 * Abre Vendas com o carrinho vazio (D-75): o carrinho fica na sessao, e todos os testes usam o mesmo login, entao o
 * que um teste deixou no carrinho apareceria no seguinte. Desiste da venda guardada, se houver.
 */
export async function abrirVendas(page) {
    await abrir(page, '/vendas');
    const desistir = page.getByRole('button', { name: 'Desistir da venda' });
    if (await desistir.count()) {
        page.once('dialog', (d) => d.accept());
        await desistir.click();
        await page.locator('[data-carrinho-vazio]').waitFor();
    }
    await abrirOutroItem(page);
}

/** D-117: vender fora do estoque ou com outro preco fica recolhido abaixo da lista de produtos. */
export async function abrirOutroItem(page) {
    const outro = page.locator('[data-outro-item]');
    if (await outro.count() && !(await outro.evaluate((d) => d.open))) await outro.locator('summary').click();
}

export async function semRolagemHorizontal(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.body.scrollWidth <= document.documentElement.clientWidth);
}

export async function alvosPequenos(page) {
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

// Foto de verdade, desenhada no navegador, para as listas mostrarem ao lado do nome.
export const fotoDeProduto = (page) => page.evaluate(() => {
    const c = document.createElement('canvas');
    c.width = 400;
    c.height = 300;
    const x = c.getContext('2d');
    x.fillStyle = '#d8e6f7';
    x.fillRect(0, 0, 400, 300);
    x.fillStyle = '#0b4f9c';
    x.fillRect(150, 50, 100, 200);
    return c.toDataURL('image/jpeg').split(',')[1];
});
