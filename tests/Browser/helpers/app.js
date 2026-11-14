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
