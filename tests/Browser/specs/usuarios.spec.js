import { SENHA, abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Componentes Livewire (Index e Form) funcionando de verdade sob a CSP: se o Alpine/Livewire dependesse de
// eval ou de script inline, a fixture automatica (helpers/fixtures.js) falharia o teste por violacao.
test('criar usuario pela tela, ver na lista, gerar nova senha e desativar', async ({ page }) => {
    const email = `func${Date.now()}@navegador.test`;
    page.on('dialog', (d) => d.accept());

    await abrir(page, '/usuarios/novo');
    await expect(page.getByRole('heading', { name: 'Criar usuário' })).toBeVisible();
    await page.getByLabel('Nome').fill('Funcionario Navegador');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Atendente').check();
    await page.getByRole('button', { name: 'Criar usuário' }).click();
    const senha = page.locator('[data-senha-temporaria]');
    await expect(senha).toBeVisible();
    await expect(senha).toHaveText(/^\S{16}$/);
    await expect(page.getByText('Usuário criado.')).toBeVisible();
    // Os campos voltam vazios depois de criar (Livewire atualizou o DOM).
    await expect(page.getByLabel('Nome')).toHaveValue('');

    await abrir(page, '/usuarios');
    const cartao = page.locator('li.cartao', { hasText: email });
    await expect(cartao).toBeVisible();
    await expect(cartao).toContainText('Atendente');
    await expect(cartao).toContainText('Situação: ativo');

    await cartao.getByRole('link', { name: 'Editar' }).click();
    await expect(page.getByRole('heading', { name: 'Editar usuário' })).toBeVisible();
    await page.getByRole('button', { name: 'Gerar nova senha temporária' }).click();
    await expect(page.locator('[data-senha-temporaria]')).toHaveText(/^\S{16}$/);

    // Desativar pede senha confirmada ha menos de 10 minutos: na rodada longa o prazo vencia no meio deste teste.
    await page.goto('/user/confirm-password');
    await page.locator('#password').fill(SENHA);
    await page.getByRole('button', { name: 'Confirmar senha' }).click();
    await page.waitForURL((url) => url.pathname !== '/user/confirm-password');
    await abrir(page, '/usuarios');
    await page.locator('li.cartao', { hasText: email }).getByRole('button', { name: 'Desativar' }).click();
    await expect(page.getByText('Usuário desativado.')).toBeVisible();
    await expect(page.locator('li.cartao', { hasText: email })).toContainText('Situação: desativado');
});

test('erro de validacao aparece na tela sem criar usuario', async ({ page }) => {
    await abrir(page, '/usuarios/novo');
    await page.getByLabel('Nome').fill('Sem Email');
    await page.getByLabel('E-mail').fill('admin@navegador.test');
    await page.getByLabel('Atendente').check();
    await page.getByRole('button', { name: 'Criar usuário' }).click();
    await expect(page.locator('span.erro[role=alert]').first()).toBeVisible();
    await expect(page.locator('[data-senha-temporaria]')).toHaveCount(0);
});
