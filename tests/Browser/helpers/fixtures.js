import { expect, test as base } from '@playwright/test';

export { expect };

/**
 * Fixture automatica: registra TODA violacao da CSP (a politica bloqueia desde o lote 6.2; o navegador bloqueia e relata) por
 * tres vias: evento securitypolicyviolation, mensagem do console e POST em /csp-report. Falha o teste se houver alguma.
 */
export const test = base.extend({
    violacoes: [
        async ({ page }, use) => {
            const achados = [];
            await page.exposeBinding('__relatarCsp', (_origem, v) => achados.push({ via: 'evento', ...v }));
            await page.addInitScript(() => {
                document.addEventListener('securitypolicyviolation', (e) => {
                    window.__relatarCsp({ diretiva: e.violatedDirective, bloqueado: e.blockedURI, arquivo: e.sourceFile, linha: e.lineNumber });
                });
            });
            page.on('console', (m) => {
                if (/content security policy|refused to (apply|execute|load|connect)/i.test(m.text())) achados.push({ via: 'console', texto: m.text() });
            });
            page.on('request', (r) => {
                if (r.method() === 'POST' && r.url().endsWith('/csp-report')) achados.push({ via: 'csp-report', url: r.url() });
            });
            page.on('pageerror', (e) => achados.push({ via: 'erro-de-pagina', texto: e.message }));
            await use(achados);
            expect(achados, 'violacoes de CSP ou erros de pagina').toEqual([]);
        },
        { auto: true },
    ],
});
