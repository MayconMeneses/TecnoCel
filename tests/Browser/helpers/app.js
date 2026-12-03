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
}
