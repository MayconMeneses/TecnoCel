// D-69: desenha o simbolo da marca (out/favicon.svg) nos icones do instalador do navegador: 192 e 512 px, e o de
// mascara (512 px com o simbolo dentro da area segura de 80%, para o sistema recortar em circulo ou quadrado).
import { chromium } from '@playwright/test';
import fs from 'node:fs';

const svg = fs.readFileSync('out/favicon.svg', 'utf8');
const navegador = await chromium.launch();
for (const [nome, lado, ocupa] of [['icon-192.png', 192, 0.78], ['icon-512.png', 512, 0.78], ['icon-maskable-512.png', 512, 0.6]]) {
    const pagina = await navegador.newPage({ viewport: { width: lado, height: lado } });
    const tam = Math.round(lado * ocupa);
    await pagina.setContent(`<!doctype html><html><body style="margin:0;width:${lado}px;height:${lado}px;display:grid;place-items:center;background:#0a1426">`
        + svg.replace('<svg ', `<svg style="display:block;width:${tam}px;height:${tam}px" `) + '</body></html>');
    await pagina.screenshot({ path: `out/${nome}` });
    await pagina.close();
}
await navegador.close();
console.log('icones ok');
