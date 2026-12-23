import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-65 (varredura tela por tela, pedido do dono): cada tela que o administrador abre, uma por uma, em 375 e 1280 px.
// Em cada uma: abre sem erro, tem um so titulo, o cabecalho com o icone da secao, nenhum botao sem nome, todo icone
// decorativo (aria-hidden), alvos de 44 px, sem rolagem horizontal e o botao de perigo em vermelho. Zero violacao de
// CSP (fixture automatica). Telas de um registro pegam o primeiro da lista; sem registro, o teste diz que nao rodou.
const TELAS = [
    ['Painel', '/painel'],
    ['Usuários da loja', '/usuarios'],
    ['Criar usuário', '/usuarios/novo'],
    ['Editar usuário', { lista: '/usuarios', link: /\/usuarios\/\d+\/editar$/ }],
    ['Clientes', '/clientes'],
    ['Cadastrar cliente', '/clientes/novo'],
    ['Cliente', { lista: '/clientes', link: /\/clientes\/[0-9a-f-]{36}$/ }],
    ['Editar cliente', { lista: '/clientes', link: /\/clientes\/[0-9a-f-]{36}$/, depois: /\/editar$/ }],
    ['Ordens de serviço', '/ordens'],
    ['Ordens de serviço (lista)', '/ordens?view=lista'],
    ['Abrir ordem de serviço', '/ordens/nova'],
    ['Ordem de serviço', { lista: '/ordens?view=lista', link: /\/ordens\/[0-9a-f-]{36}$/ }],
    ['Orçamento da ordem', { lista: '/ordens?view=lista', link: /\/ordens\/[0-9a-f-]{36}$/, depois: /\/orcamento$/ }],
    ['Garantias', '/garantias'],
    ['Vendas no balcão', '/vendas'],
    ['Estoque', '/estoque'],
    ['Cadastrar item no estoque', '/estoque/novo'],
    ['Item do estoque', { lista: '/estoque', link: /\/estoque\/[0-9a-f-]{36}$/ }],
    ['Fiado', '/fiado'],
    ['Despesas da loja', '/despesas'],
    ['Relatórios', '/relatorios'],
    ['Auditoria', '/auditoria'],
    ['Dados da loja', '/loja/dados'],
    ['Pagamentos', '/loja/pagamentos'],
    ['Segurança da conta', '/conta/seguranca'],
];

/** Endereco da tela: direto, ou o primeiro registro da lista (e, se pedido, um link dentro dele). */
async function endereco(page, destino) {
    if (typeof destino === 'string') {
        return destino;
    }
    await abrir(page, destino.lista);
    const hrefs = await page.locator('main a[href]').evaluateAll((as) => as.map((a) => new URL(a.href).pathname));
    const achado = hrefs.find((h) => destino.link.test(h));
    if (!achado || !destino.depois) {
        return achado;
    }
    await abrir(page, achado);
    const dentro = await page.locator('main a[href]').evaluateAll((as) => as.map((a) => new URL(a.href).pathname));

    return dentro.find((h) => destino.depois.test(h));
}

// Registros para as telas de um registro: usuario, cliente com OS e item do estoque, criados pela propria tela.
test('prepara um usuario, um cliente com OS e um item do estoque', async ({ page }) => {
    const fim = String(Date.now()).slice(-6);
    await abrir(page, '/usuarios/novo');
    await page.getByLabel('Nome').fill(`Varredura ${fim}`);
    await page.getByLabel('E-mail').fill(`varredura${fim}@navegador.test`);
    await page.getByLabel('Atendente').check();
    await page.getByRole('button', { name: 'Criar usuário' }).click();
    await expect(page.getByText('Usuário criado.')).toBeVisible();

    await abrir(page, '/clientes/novo');
    await page.getByLabel('Nome', { exact: true }).fill(`Cliente Varredura ${fim}`);
    await page.getByLabel('Telefone com DDD').fill(`(85) 96${fim.slice(0, 3)}-${fim.slice(2, 6)}`);
    await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
    await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
    await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
    await page.getByLabel('Marca', { exact: true }).fill('Samsung');
    await page.getByLabel('Modelo', { exact: true }).fill('Galaxy A15');
    await page.getByLabel('Defeito informado pelo cliente').fill('Não liga');
    await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
    await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();

    await abrir(page, '/estoque/novo');
    await page.getByLabel('Peça', { exact: true }).check();
    await page.getByLabel('Nome do item').fill(`Película varredura ${fim}`);
    await page.getByLabel('Quantidade que entra').fill('2');
    await page.getByRole('button', { name: 'Cadastrar item' }).click();
    await expect(page.getByRole('heading', { name: `Película varredura ${fim}` })).toBeVisible();
});

for (const [nome, destino] of TELAS) {
    test(`tela ${nome}: cabecalho, botoes e tamanho, em 375 e 1280 px`, async ({ page }) => {
        const caminho = await endereco(page, destino);
        test.skip(!caminho, `NOT_RUN: nenhum registro para abrir em ${nome}`);
        for (const largura of [375, 1280]) {
            await page.setViewportSize({ width: largura, height: 900 });
            await abrir(page, caminho);
            const onde = `${nome} em ${largura}px`;

            await expect(page.locator('h1'), `um titulo so em ${onde}`).toHaveCount(1);
            await expect(page.locator('.cabecalho-tela .cabecalho-icone svg[aria-hidden="true"]'), `icone do cabecalho em ${onde}`).toBeVisible();
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth), `rolagem horizontal em ${onde}`).toBe(true);

            const problemas = await page.evaluate(() => [...document.querySelectorAll('main button, main a.botao, main a.atalho, main a.acao-principal')]
                .filter((el) => el.getClientRects().length > 0)
                .flatMap((el) => {
                    const r = el.getBoundingClientRect();
                    const nomeAcessivel = (el.getAttribute('aria-label') || el.textContent || '').trim();
                    const saida = [];
                    if (nomeAcessivel === '') saida.push(`sem nome: ${el.outerHTML.slice(0, 60)}`);
                    if (r.width < 43.5 || r.height < 43.5) saida.push(`pequeno ${Math.round(r.width)}x${Math.round(r.height)}: ${nomeAcessivel.slice(0, 30)}`);
                    if ([...el.querySelectorAll('svg')].some((s) => s.getAttribute('aria-hidden') !== 'true')) saida.push(`icone sem aria-hidden: ${nomeAcessivel.slice(0, 30)}`);
                    if (el.classList.contains('perigo') && getComputedStyle(el).color !== 'rgb(156, 28, 28)') saida.push(`perigo sem vermelho: ${nomeAcessivel.slice(0, 30)}`);
                    return saida;
                }));
            expect(problemas, `botoes em ${onde}`).toEqual([]);
        }
    });
}
