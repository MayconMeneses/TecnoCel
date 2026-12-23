import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// Lote 2.3: anexar foto na OS e ver a miniatura em 375 e 1280 px, sem rolagem horizontal, com alvos de 44 px
// e zero violacao de CSP (a fixture automatica falha o teste se houver alguma).
async function semRolagemHorizontal(page) {
    return page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth && document.body.scrollWidth <= document.documentElement.clientWidth);
}

async function alvosPequenos(page) {
    return page.evaluate(() => {
        const pequenos = [];
        for (const el of document.querySelectorAll('a:not(.pular), button, input:not([type=hidden]):not([type=checkbox]), select')) {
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

/** JPEG sintetico gerado no proprio navegador (canvas), para nao depender de arquivo no disco. */
async function jpeg(page, largura, altura) {
    const base64 = await page.evaluate(([w, h]) => {
        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        const x = c.getContext('2d');
        x.fillStyle = '#c03030';
        x.fillRect(0, 0, w, h);
        x.fillStyle = '#2030c0';
        x.fillRect(0, 0, w / 2, h / 2);
        return c.toDataURL('image/jpeg', 0.9).split(',')[1];
    }, [largura, altura]);

    return Buffer.from(base64, 'base64');
}

for (const largura of [375, 1280]) {
    test(`fotos da OS em ${largura}px: anexar, ver a miniatura, recusar arquivo falso e remover`, async ({ page }) => {
        await page.setViewportSize({ width: largura, height: 800 });
        const nome = `Cliente Foto${largura}x${Date.now()}`;
        const fim = String(Date.now()).slice(-4);

        await abrir(page, '/clientes/novo');
        await page.getByLabel('Nome', { exact: true }).fill(nome);
        await page.getByLabel('Telefone com DDD').fill(`(85) 9${String(largura).padEnd(4, '2')}-${fim}`);
        await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
        await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
        await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
        await page.getByLabel('Marca', { exact: true }).fill('Motorola');
        await page.getByLabel('Modelo', { exact: true }).fill('G54');
        await page.getByLabel('Defeito informado pelo cliente').fill('Nao liga');
        await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
        await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();

        // D-49: as fotos ficam recolhidas em "Ver fotos".
        await page.getByText('Ver fotos').click();
        const secao = page.locator('section[aria-labelledby="titulo-fotos"]');
        await expect(secao.getByRole('heading', { name: 'Fotos do aparelho' })).toBeVisible();
        await expect(secao.getByText('Nenhuma foto anexada.')).toBeVisible();
        await conferir(page, 'detalhe da OS sem fotos');

        // Arquivo que nao e imagem, mesmo chamado .jpg: recusado com mensagem junto do campo.
        await secao.getByLabel(/Anexar foto/).setInputFiles({ name: 'falsa.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('isto nao e uma foto') });
        await secao.getByRole('button', { name: 'Anexar foto', exact: true }).click();
        await expect(secao.getByRole('alert')).toContainText('JPEG, PNG ou WebP');
        await expect(secao.locator('[data-photos]')).toHaveCount(0);

        // Foto valida: aparece a miniatura carregada (largura natural > 0), com texto alternativo.
        await secao.getByLabel(/Anexar foto/).setInputFiles({ name: 'foto-do-celular.jpg', mimeType: 'image/jpeg', buffer: await jpeg(page, 800, 600) });
        await secao.getByRole('button', { name: 'Anexar foto', exact: true }).click();
        await expect(secao.getByText('Foto anexada.')).toBeVisible();
        const miniatura = secao.locator('[data-photos] img.miniatura');
        await expect(miniatura).toHaveCount(1);
        await expect(miniatura).toHaveAttribute('alt', /^Foto 1 do aparelho/);
        await expect.poll(() => miniatura.evaluate((img) => img.complete && img.naturalWidth)).toBe(800);
        const origem = await miniatura.getAttribute('src');
        expect(origem).toMatch(/\/anexos\/[0-9a-f-]{36}\?.*signature=/);
        expect(origem).not.toContain('foto-do-celular');
        await expect(miniatura).toBeVisible();
        await conferir(page, 'detalhe da OS com foto');

        // O link assinado e entregue sem cache e como imagem.
        const resposta = await page.request.get(origem);
        expect(resposta.status()).toBe(200);
        expect(resposta.headers()['content-type']).toBe('image/jpeg');
        expect(resposta.headers()['cache-control']).toMatch(/no-store/);

        // Remocao exige motivo.
        await secao.getByRole('button', { name: 'Remover foto 1' }).click();
        await expect(secao.getByText('Informe o motivo da remoção.')).toBeVisible();
        await secao.getByLabel('Motivo para remover a foto 1').fill('Foto desfocada');
        await secao.getByRole('button', { name: 'Remover foto 1' }).click();
        await expect(secao.getByText('Foto removida.')).toBeVisible();
        await expect(secao.getByText('Nenhuma foto anexada.')).toBeVisible();
        await conferir(page, 'detalhe da OS apos remover');
    });
}
