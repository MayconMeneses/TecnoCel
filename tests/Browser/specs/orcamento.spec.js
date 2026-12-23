import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Lote 2.6: aprovar e recusar o orcamento enviado em 375 e 1280 px, sem rolagem horizontal, com alvos de 44 px e
// zero violacao de CSP (a fixture automatica falha o teste se houver alguma).
async function semRolagemHorizontal(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.body.scrollWidth <= document.documentElement.clientWidth);
}

async function alvosPequenos(page) {
    return page.evaluate(() => {
        const pequenos = [];
        for (const el of document.querySelectorAll('a:not(.pular), button, input:not([type=hidden]):not([type=checkbox]), select, textarea')) {
            const r = el.getBoundingClientRect();
            if (r.width === 0 || r.height === 0) continue;
            if (r.width < 43.5 || r.height < 43.5) pequenos.push(`${el.tagName.toLowerCase()} "${(el.textContent || el.id).trim().slice(0, 30)}" ${Math.round(r.width)}x${Math.round(r.height)}`);
        }

        return pequenos;
    });
}

async function conferir(page, rotulo) {
    expect(await semRolagemHorizontal(page), `rolagem horizontal em ${rotulo}`).toBe(true);
    expect(await alvosPequenos(page), `alvos pequenos em ${rotulo}`).toEqual([]);
}

/** Cria tecnico, cliente e OS, atribui o tecnico, inicia o diagnostico, monta e envia o orcamento. Termina na tela do orcamento. */
async function osComOrcamentoEnviado(page, marca) {
    const tecnico = `Tecnico ${marca}`;
    await abrir(page, '/usuarios/novo');
    await page.getByLabel('Nome').fill(tecnico);
    await page.getByLabel('E-mail').fill(`tec${marca}@navegador.test`);
    await page.getByLabel('Técnico').check();
    await page.getByRole('button', { name: 'Criar usuário' }).click();
    await expect(page.getByText('Usuário criado.')).toBeVisible();

    const fim = String(Date.now()).slice(-4);
    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente ${marca}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 9${marca.replace(/\D/g, '').slice(-4).padStart(4, '3')}-${fim}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Motorola');
    await page.getByLabel('Modelo', { exact: true }).fill('G54');
    await page.getByLabel('Defeito informado pelo cliente').fill('Nao liga');
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();

    // D-49: bloco recolhido aberto continua aberto (e com o mesmo conteudo) depois de uma acao que insere outro bloco.
    await page.getByText('Ver fotos').click();
    await page.getByLabel('Atribuir técnico').selectOption({ label: tecnico });
    await page.getByRole('button', { name: 'Atribuir técnico' }).click();
    await expect(page.locator('[data-technician]')).toContainText(tecnico);
    await expect(page.locator('[data-extra="fotos"]')).toHaveAttribute('open', '');
    await expect(page.locator('[data-extra="fotos"] #titulo-fotos')).toBeVisible();
    await expect(page.locator('[data-extra="tecnico"]')).toContainText('Trocar técnico');
    await expect(page.locator('[data-extra="tecnico"]')).not.toHaveAttribute('open', '');
    await page.getByRole('button', { name: 'Iniciar diagnóstico' }).click();
    await expect(page.getByText('Status: Em diagnóstico')).toBeVisible();

    await page.getByRole('link', { name: 'Orçamento', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Novo orçamento' })).toBeVisible();
    await page.getByLabel('Descrição').fill('Troca de tela');
    await page.getByLabel('Preço unitário (R$)').fill('400,00');
    await page.getByRole('button', { name: 'Enviar orçamento' }).click();
    await expect(page.getByText('Orçamento enviado.')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Versão 1 · Enviado' })).toBeVisible();
}

for (const largura of [375, 1280]) {
    test(`aprovar orcamento em ${largura}px: canal, quem aprovou e peca; OS vai para o conserto`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 900 });
        await osComOrcamentoEnviado(page, `Ap${largura}x${Date.now()}`);
        await conferir(page, 'orcamento enviado com decisao');

        // D-105: quem aprovou e a peca ja vem preenchidos; o canal nao, e sem ele nada e decidido.
        await expect(page.getByLabel('Quem aprovou (nome do cliente)')).toHaveValue(/^Cliente Ap/);
        await expect(page.getByLabel('Situação da peça')).toHaveValue('available');
        await page.getByRole('button', { name: 'Aprovar orçamento' }).click();
        await expect(page.getByText('Escolha o canal da aprovação.')).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Versão 1 · Enviado' })).toBeVisible();
        await conferir(page, 'decisao com erro');

        await page.getByLabel('Canal da aprovação').selectOption('phone');
        await page.getByLabel('Quem aprovou (nome do cliente)').fill('Maria da Silva');
        await page.getByLabel('Situação da peça').selectOption('available');
        await page.getByRole('button', { name: 'Aprovar orçamento' }).click();
        await expect(page.getByText('Orçamento aprovado.')).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Versão 1 · Aprovado' })).toBeVisible();
        await expect(page.locator('[data-quote-decision-record]')).toContainText('aprovado por Maria da Silva (Telefone)');
        await expect(page.getByRole('button', { name: 'Aprovar orçamento' })).toHaveCount(0);
        await expect(page.getByRole('button', { name: 'Recusar orçamento' })).toHaveCount(0);
        await conferir(page, 'orcamento aprovado');

        await page.getByRole('link', { name: 'Voltar à ordem' }).click();
        await expect(page.getByText('Status: Em conserto')).toBeVisible();
    });

    test(`recusar orcamento em ${largura}px: um clique com confirmacao simples; OS pronta sem conserto`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 900 });
        await osComOrcamentoEnviado(page, `Re${largura}x${Date.now()}`);
        const dialogos = [];
        page.on('dialog', (d) => {
            dialogos.push(d.message());
            d.accept();
        });

        await page.getByRole('button', { name: 'Recusar orçamento' }).click();
        await expect(page.getByText('Orçamento recusado.')).toBeVisible();
        expect(dialogos).toHaveLength(1);
        await expect(page.getByRole('heading', { name: 'Versão 1 · Recusado' })).toBeVisible();
        const registro = page.locator('[data-quote-decision-record]');
        await expect(registro).toContainText('Recusado em');
        await expect(registro).not.toContainText('aprovado por');
        await conferir(page, 'orcamento recusado');

        await page.getByRole('link', { name: 'Voltar à ordem' }).click();
        await expect(page.getByText('Status: Pronto para retirada')).toBeVisible();
        await expect(page.getByText('Devolvido sem conserto').first()).toBeVisible();
    });
}
