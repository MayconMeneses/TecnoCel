import { abrir } from '../helpers/app.js';
import { expect, test } from '../helpers/fixtures.js';

// D-69: instalar pelo navegador. O proprio Chromium diz se a pagina pode ser instalada (manifesto e icones validos).
// O ambiente de teste e http sem localhost, entao o unico motivo aceito e "nao e origem segura": em https (homologacao)
// ele some.
test('o Chromium aceita o manifesto e os icones para instalar o sistema', async ({ page }) => {
    await abrir(page, '/painel');
    const cdp = await page.context().newCDPSession(page);
    const manifesto = await cdp.send('Page.getAppManifest');
    expect(manifesto.errors).toEqual([]);
    const { installabilityErrors } = await cdp.send('Page.getInstallabilityErrors');
    const motivos = installabilityErrors.map((e) => e.errorId).filter((id) => id !== 'not-from-secure-origin');
    expect(motivos).toEqual([]);
    await page.locator('[data-instalar-app] summary').click();
    await expect(page.locator('[data-instalar-app]')).toContainText('Instalar');
});
