import { abrir } from './app.js';
import { expect } from './fixtures.js';

/** "R$ 1.234,56" -> 123456 (centavos). */
export function centavos(texto) {
    return Number(texto.replace(/[^\d,]/g, '').replace(',', ''));
}

/**
 * Cria tecnico, cliente e OS, atribui o tecnico, diagnostica, envia orcamento de `valor` e aprova por telefone com a
 * peca disponivel. Termina na tela da OS, com status Em conserto.
 */
export async function osAprovada(page, marca, valor) {
    const tecnico = `Tecnico ${marca}`;
    await abrir(page, '/usuarios/novo');
    await page.getByLabel('Nome').fill(tecnico);
    await page.getByLabel('E-mail').fill(`tec${marca.toLowerCase()}@navegador.test`);
    await page.getByLabel('Técnico').check();
    await page.getByRole('button', { name: 'Criar usuário' }).click();
    await expect(page.getByText('Usuário criado.')).toBeVisible();

    const fim = String(Date.now()).slice(-4);
    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente ${marca}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 97${fim.slice(0, 3)}-${fim}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Samsung');
    await page.getByLabel('Modelo', { exact: true }).fill('A15');
    await page.getByLabel('Defeito informado pelo cliente').fill('Tela quebrada');
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();

    await page.getByLabel('Atribuir técnico').selectOption({ label: tecnico });
    await page.getByRole('button', { name: 'Atribuir técnico' }).click();
    await expect(page.locator('[data-technician]')).toContainText(tecnico);
    await page.getByRole('button', { name: 'Iniciar diagnóstico' }).click();
    await expect(page.getByText('Status: Em diagnóstico')).toBeVisible();

    await page.getByRole('link', { name: 'Orçamento', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Novo orçamento' })).toBeVisible();
    await page.getByLabel('Descrição').fill(`Troca de tela ${marca}`);
    await page.getByLabel('Preço unitário (R$)').fill(valor);
    await page.getByRole('button', { name: 'Enviar orçamento' }).click();
    await expect(page.getByText('Orçamento enviado.')).toBeVisible();
    await page.getByLabel('Canal da aprovação').selectOption('phone');
    await page.getByLabel('Quem aprovou (nome do cliente)').fill('Maria da Silva');
    await page.getByLabel('Situação da peça').selectOption('available');
    await page.getByRole('button', { name: 'Aprovar orçamento' }).click();
    await expect(page.getByText('Orçamento aprovado.')).toBeVisible();
    await page.getByRole('link', { name: 'Voltar à ordem' }).click();
    await expect(page.getByText('Status: Em conserto')).toBeVisible();
}

/** Indicadores do relatorio na tela (data-ind), em numeros: contagens e centavos. */
export async function indicadores(page) {
    await abrir(page, '/relatorios');
    await expect(page.locator('[data-report-title]')).toBeVisible();
    const valores = {};
    for (const celula of await page.locator('[data-ind]').all()) {
        const texto = (await celula.textContent()).trim();
        valores[await celula.getAttribute('data-ind')] = texto.includes('R$') ? centavos(texto) : Number(texto);
    }

    return valores;
}
