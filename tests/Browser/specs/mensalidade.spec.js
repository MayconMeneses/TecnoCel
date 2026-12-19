import { SENHA } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';
import { totp } from '../helpers/totp.js';

// Fase 5 (D-86): "Sua mensalidade", faixa de atraso e loja bloqueada. As lojas "atraso" e "bloqueada" sao criadas e
// ligadas pelo script do navegador (tests/Browser/billing-seed.sh); cada uma tem o seu administrador, sem sessao guardada.
test.use({ storageState: { cookies: [], origins: [] } });

/** Primeiro acesso do administrador (senha provisoria, troca de senha e TOTP); na loja bloqueada tudo isso continua aberto. */
async function primeiroAcesso(page, email, provisoria) {
    await page.goto('/login');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha').fill(provisoria);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/senha\/trocar/);
    await page.locator('#current_password').fill(provisoria);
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
}

async function semRolagemNoCelular(page, nome) {
    await page.setViewportSize({ width: 375, height: 800 });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
    await page.screenshot({ path: `./out/capturas/${nome}-375.png`, fullPage: true });
    await page.setViewportSize({ width: 1280, height: 800 });
}

test('loja em atraso: faixa com o prazo, mensalidade com valor e botao; pagar sem Master avisa e nao sai da tela', async ({ page }) => {
    await primeiroAcesso(page, 'admin@atraso.test', process.env.ATRASO_TEMP_PASSWORD);
    await page.goto('/painel');
    const faixa = page.locator('[data-faixa-cobranca]');
    await expect(faixa).toContainText('Mensalidade em atraso');
    await expect(faixa).toContainText(/Pague até \d{2}\/\d{2}\/\d{4}/);
    await page.screenshot({ path: './out/capturas/mensalidade-faixa-atraso.png' });

    await faixa.getByRole('link', { name: 'Ver sua mensalidade' }).click();
    await expect(page).toHaveURL(/\/mensalidade$/);
    await expect(page.getByRole('heading', { level: 2, name: 'Em atraso' })).toBeVisible();
    await expect(page.locator('[data-valor]')).toHaveText('R$ 159,90');
    await expect(page.getByRole('link', { name: 'Sua mensalidade' })).toHaveAttribute('aria-current', 'page');
    const pagar = page.getByRole('button', { name: 'Pagar no Mercado Pago' });
    const caixa = await pagar.boundingBox();
    expect(Math.min(caixa.width, caixa.height)).toBeGreaterThanOrEqual(43.5);
    await page.screenshot({ path: './out/capturas/mensalidade-atraso.png', fullPage: true });
    await semRolagemNoCelular(page, 'mensalidade-atraso');

    await pagar.click();
    await expect(page).toHaveURL(/\/mensalidade$/);
    await expect(page.getByRole('alert')).toContainText('Não foi possível abrir o pagamento agora');
    await page.goto('/clientes');
    await expect(page).toHaveURL(/\/clientes$/);
});

test('loja bloqueada: entra, troca a senha e cadastra o TOTP; so mensalidade e OS em consulta', async ({ page }) => {
    await primeiroAcesso(page, 'admin@bloqueada.test', process.env.BLOQUEADA_TEMP_PASSWORD);
    await page.goto('/painel');
    await expect(page).toHaveURL(/\/mensalidade$/);
    await expect(page.locator('[data-faixa-cobranca]')).toContainText('Loja bloqueada por falta de pagamento');
    await expect(page.locator('[data-mensalidade]')).toContainText('A loja está bloqueada por falta de pagamento');
    await expect(page.getByRole('link', { name: 'Painel' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Clientes' })).toHaveCount(0);
    await page.screenshot({ path: './out/capturas/mensalidade-bloqueada.png', fullPage: true });
    await semRolagemNoCelular(page, 'mensalidade-bloqueada');

    await page.getByRole('link', { name: 'Ordens de serviço' }).first().click();
    await expect(page).toHaveURL(/\/ordens$/);
    await expect(page.getByRole('link', { name: 'Nova ordem de serviço' })).toHaveCount(0);
    await page.screenshot({ path: './out/capturas/mensalidade-bloqueada-ordens.png' });
    for (const caminho of ['/clientes', '/estoque', '/vendas', '/usuarios']) {
        await page.goto(caminho);
        await expect(page).toHaveURL(/\/mensalidade$/);
    }
    await page.getByRole('button', { name: 'Sair' }).click();
    await expect(page).toHaveURL(/\/login$|\/$/);
});
