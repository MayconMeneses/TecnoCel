import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-98: ate 4 fotos do aparelho recebido na abertura da OS, em 375 e 1280 px, sem rolagem horizontal, com alvos de 44 px
// e zero violacao de CSP (a fixture automatica falha o teste se houver alguma).
async function conferir(page, rotulo) {
    const r = await page.evaluate(() => {
        const pequenos = [];
        for (const el of document.querySelectorAll('[data-fotos-recebimento] button, [data-fotos-recebimento] input')) {
            const c = el.getBoundingClientRect();
            if (c.width < 43.5 || c.height < 43.5) pequenos.push(`${el.tagName} ${Math.round(c.width)}x${Math.round(c.height)}`);
        }

        return { rola: document.documentElement.scrollWidth > document.documentElement.clientWidth, pequenos };
    });
    expect(r, rotulo).toEqual({ rola: false, pequenos: [] });
}

/** JPEG sintetico com a cor pedida, gerado no proprio navegador. */
async function jpeg(page, cor) {
    const base64 = await page.evaluate((c) => {
        const tela = document.createElement('canvas');
        tela.width = 800;
        tela.height = 600;
        const x = tela.getContext('2d');
        x.fillStyle = c;
        x.fillRect(0, 0, 800, 600);

        return tela.toDataURL('image/jpeg', 0.9).split(',')[1];
    }, cor);

    return { name: 'foto-do-celular.jpg', mimeType: 'image/jpeg', buffer: Buffer.from(base64, 'base64') };
}

for (const largura of [375, 1280]) {
    test(`abertura da OS em ${largura}px com fotos do aparelho recebido: ate 4, retirar e ver na ordem`, async ({ page }) => {
        test.slow(); // sao muitos envios seguidos: cada foto e um pedido proprio
        await page.setViewportSize({ width: largura, height: 800 });
        await abrir(page, '/clientes/novo');
        await page.getByLabel('Nome', { exact: true }).fill(`Cliente Recebido${largura}x${Date.now()}`);
        await page.getByLabel('Telefone com DDD').fill(`(85) 9${String(largura).padEnd(4, '3')}-${String(Date.now()).slice(-4)}`);
        await page.getByRole('button', { name: 'Cadastrar cliente' }).click();
        await page.getByRole('link', { name: 'Abrir ordem de serviço' }).click();
        await page.getByRole('button', { name: 'Digitar marca e modelo' }).click();
        await page.getByLabel('Marca', { exact: true }).fill('Motorola');
        await page.getByLabel('Modelo', { exact: true }).fill('G54');
        await page.getByLabel('Defeito informado pelo cliente').fill('Tela trincada');

        await page.getByText('Mais detalhes (opcional)').click();
        const campo = page.locator('[data-fotos-recebimento]');
        const miniaturas = campo.locator('img.miniatura');
        await expect(campo.getByLabel(/Adicionar foto \(0 de 4\)/)).toBeVisible();
        await conferir(page, 'sem fotos');

        let n = 0;
        for (const cor of ['#c03030', '#30a040', '#2030c0', '#d0a020']) {
            await campo.locator('#intake-photo').setInputFiles(await jpeg(page, cor));
            n += 1;
            await expect(miniaturas).toHaveCount(n);
            await expect.poll(() => miniaturas.nth(n - 1).evaluate((img) => img.complete && img.naturalWidth)).toBe(800);
        }
        await expect(campo.getByText('4 de 4 fotos. Retire uma para trocar.')).toBeVisible();
        await expect(campo.locator('#intake-photo')).toHaveCount(0);
        await conferir(page, 'com 4 fotos');
        await campo.scrollIntoViewIfNeeded();
        await page.screenshot({ path: `./out/capturas/fotos-recebimento-${largura}.png`, fullPage: true });

        await campo.getByRole('button', { name: 'Retirar foto 2' }).click();
        await expect(miniaturas).toHaveCount(3);
        await expect(campo.getByLabel(/Adicionar outra foto \(3 de 4\)/)).toBeVisible();
        await expect(page.getByLabel('Defeito informado pelo cliente')).toHaveValue('Tela trincada');

        await page.getByRole('button', { name: 'Abrir ordem de serviço' }).click();
        await expect(page.getByRole('heading', { name: /Ordem de serviço \d{3,}\/\d{2}/ })).toBeVisible();
        await expect(page.getByText('3 fotos salvas.')).toBeVisible();
        await page.getByText('Ver fotos').click();
        await expect(page.locator('[data-photos] img.miniatura')).toHaveCount(3);
        await expect.poll(() => page.locator('[data-photos] img.miniatura').first().evaluate((img) => img.complete && img.naturalWidth)).toBe(800);
    });
}
