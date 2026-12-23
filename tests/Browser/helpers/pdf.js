import { inflateSync } from 'node:zlib';

/**
 * Imagem do QR Code de dentro do PDF da etiqueta (D-104), em tons de cinza: { largura, altura, pontos }. Desfaz o
 * FlateDecode e os filtros de linha do PNG, para o teste ler o mesmo QR que sai na impressora.
 */
export function imagemDoPdf(pdf) {
    const texto = pdf.toString('latin1');
    for (const m of texto.matchAll(/<<([^]*?)>>\s*stream\r?\n/g)) {
        const obj = texto.slice(texto.lastIndexOf(' obj', m.index), m.index + m[0].length);
        if (!/\/Subtype\s*\/Image/.test(obj)) continue;
        // A transparencia do PNG (SMask) e uma imagem a parte, toda branca, gravada antes da figura: nao e o QR.
        const numero = texto.slice(0, texto.lastIndexOf(' obj', m.index)).match(/(\d+) \d+$/)?.[1];
        if (numero && texto.includes(`/SMask ${numero} 0 R`)) continue;
        const n = (chave, padrao) => Number(obj.match(new RegExp(`/${chave}\\s+(\\d+)`))?.[1] ?? padrao);
        const [largura, altura, canais, bits] = [n('Width'), n('Height'), n('Colors', /DeviceRGB/.test(obj) ? 3 : 1), n('BitsPerComponent', 8)];
        const inicio = m.index + m[0].length;
        const dados = inflateSync(pdf.subarray(inicio, inicio + n('Length')));
        const bpp = Math.max(1, (canais * bits) / 8);
        const linha = Math.ceil((largura * canais * bits) / 8);
        const temFiltro = dados.length >= (linha + 1) * altura;
        const saida = Buffer.alloc(linha * altura);
        for (let y = 0; y < altura; y++) {
            const base = y * (linha + (temFiltro ? 1 : 0));
            const filtro = temFiltro ? dados[base] : 0;
            for (let x = 0; x < linha; x++) {
                const a = x >= bpp ? saida[y * linha + x - bpp] : 0;
                const b = y ? saida[(y - 1) * linha + x] : 0;
                const c = y && x >= bpp ? saida[(y - 1) * linha + x - bpp] : 0;
                const p = a + b - c;
                const [pa, pb, pc] = [Math.abs(p - a), Math.abs(p - b), Math.abs(p - c)];
                const paeth = pa <= pb && pa <= pc ? a : pb <= pc ? b : c;
                saida[y * linha + x] = dados[base + (temFiltro ? 1 : 0) + x] + [0, a, b, (a + b) >> 1, paeth][filtro];
            }
        }
        const pontos = Array.from({ length: largura * altura }, (_, i) => {
            const y = Math.floor(i / largura);
            const x = i % largura;
            if (bits === 8) return saida[y * linha + x * canais];

            return ((saida[y * linha + ((x * bits) >> 3)] >> (8 - bits - ((x * bits) & 7))) & ((1 << bits) - 1)) * (255 / ((1 << bits) - 1));
        });

        return { largura, altura, pontos };
    }
    throw new Error('PDF sem imagem');
}
