import { SENHA } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';
import { totp } from '../helpers/totp.js';

// Primeiro acesso do administrador criado por platform:store-create-admin (D-13): login com a senha provisoria,
// troca de senha, cadastro do TOTP (obrigatorio para administradores) e guarda a sessao para as outras telas.
test('onboarding do administrador: senha provisoria, troca de senha e TOTP', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('E-mail').fill(process.env.ADMIN_EMAIL);
    await page.getByLabel('Senha').fill(process.env.ADMIN_TEMP_PASSWORD);
    await page.getByRole('button', { name: 'Entrar' }).click();

    await expect(page).toHaveURL(/\/senha\/trocar/);
    await expect(page.getByRole('heading', { name: 'Trocar senha' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Painel' })).toHaveCount(0);
    await page.locator('#current_password').fill(process.env.ADMIN_TEMP_PASSWORD);
    await page.locator('#password').fill(SENHA);
    await page.locator('#password_confirmation').fill(SENHA);
    await page.getByRole('button', { name: 'Salvar nova senha' }).click();

    await page.goto('/user/confirm-password');
    await page.locator('#password').fill(SENHA);
    await page.getByRole('button', { name: 'Confirmar senha' }).click();
    await page.goto('/conta/seguranca');
    await page.getByRole('button', { name: 'Ativar verificação em duas etapas' }).click();
    const chave = (await page.locator('code').first().innerText()).trim();
    await page.locator('#code').fill(totp(chave));
    await page.getByRole('button', { name: 'Ativar', exact: true }).click();
    await expect(page.getByText('Verificação em duas etapas ativa.')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Códigos de recuperação' })).toBeVisible();

    // D-87: no primeiro acesso o administrador da loja do cliente passa uma vez pela tela da logo; "Agora nao" segue ao painel.
    await page.goto('/painel');
    await expect(page.getByRole('heading', { name: 'Logo da sua loja' })).toBeVisible();
    await page.getByRole('button', { name: 'Agora não' }).click();
    await expect(page.getByRole('heading', { name: 'Painel' })).toBeVisible();
    await expect(page.locator('header')).toContainText('Loja Navegador');
    await page.context().storageState({ path: './out/admin.json' });
});
