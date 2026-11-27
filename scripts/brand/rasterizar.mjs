// Desenha public/brand/logo.svg (copiada para out/logo.svg) no Chromium com fundo transparente e salva um PNG largo.
import { chromium } from '@playwright/test';
import fs from 'node:fs';

const svg = fs.readFileSync('out/logo.svg', 'utf8').replace('<svg ', '<svg style="display:block;width:1800px;height:auto" ')
    // As letras brancas (feitas para a barra escura) viram cinza-escuro para aparecer no papel branco.
    .replaceAll('fill="#ffffff"', 'fill="#1b1f24"');
const navegador = await chromium.launch();
const pagina = await navegador.newPage({ viewport: { width: 1800, height: 800 } });
await pagina.setContent(`<!doctype html><html><body style="margin:0;background:transparent">${svg}</body></html>`);
await pagina.locator('svg').screenshot({ path: 'out/logo-sistema.png', omitBackground: true });
await navegador.close();
console.log('png ok');
