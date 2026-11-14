import { createHmac } from 'node:crypto';

const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function base32(texto) {
    let bits = '';
    for (const c of texto.replace(/=+$/, '').toUpperCase()) bits += ALFABETO.indexOf(c).toString(2).padStart(5, '0');
    const bytes = [];
    for (let i = 0; i + 8 <= bits.length; i += 8) bytes.push(parseInt(bits.slice(i, i + 8), 2));

    return Buffer.from(bytes);
}

/** Codigo TOTP de 6 digitos (RFC 6238, SHA-1, 30 s) para o segredo em base32. */
export function totp(segredo, agora = Date.now()) {
    const contador = Buffer.alloc(8);
    contador.writeBigUInt64BE(BigInt(Math.floor(agora / 30000)));
    const h = createHmac('sha1', base32(segredo)).update(contador).digest();
    const o = h[19] & 15;
    const n = ((h[o] & 0x7f) << 24) | (h[o + 1] << 16) | (h[o + 2] << 8) | h[o + 3];

    return String(n % 1000000).padStart(6, '0');
}
