// D-114: entrega bytes a impressora de cupom. Bluetooth comum ou cabo (Web Serial) e Bluetooth BLE (Web Bluetooth).
const SERVICOS = ['000018f0-0000-1000-8000-00805f9b34fb', '0000ff00-0000-1000-8000-00805f9b34fb', '0000ffe0-0000-1000-8000-00805f9b34fb',
    'e7810a71-73ae-499d-8c15-faa9aef0c3f2', '49535343-fe7d-4ae5-8fa9-9fafd205e455'];
const pausa = (ms) => new Promise((r) => setTimeout(r, ms));

const limite = (promessa, ms, aviso) => {
    let relogio;
    const tempo = new Promise((_, falha) => { relogio = setTimeout(() => falha(new Error(aviso)), ms); });
    return Promise.race([promessa, tempo]).finally(() => clearTimeout(relogio));
};

export const suporta = (tipo) => (tipo === 'ble' ? 'bluetooth' in navigator : 'serial' in navigator);

async function abrirSerial(porta) {
    if (!porta.writable) await limite(porta.open({ baudRate: 9600, bufferSize: 4096 }), 20000, 'A impressora não respondeu.');
    return {
        async enviar(bytes) {
            const escritor = porta.writable.getWriter();
            try {
                for (let i = 0; i < bytes.length; i += 512) await limite(escritor.write(bytes.slice(i, i + 512)), 15000, 'A impressora parou de receber.');
            } finally { escritor.releaseLock(); }
        },
        fechar: () => porta.close(),
    };
}

async function abrirBle(aparelho) {
    const servidor = await limite(aparelho.gatt.connect(), 20000, 'A impressora não respondeu.');
    let canal = null;
    for (const servico of await servidor.getPrimaryServices()) {
        for (const c of await servico.getCharacteristics()) {
            if (!canal && (c.properties.write || c.properties.writeWithoutResponse)) canal = c;
        }
    }
    if (!canal) { aparelho.gatt.disconnect(); throw new Error('Este aparelho Bluetooth não recebe cupom.'); }
    return {
        async enviar(bytes) {
            for (let i = 0; i < bytes.length; i += 100) {
                const parte = bytes.slice(i, i + 100);
                if (canal.properties.write) await canal.writeValueWithResponse(parte);
                else { await canal.writeValueWithoutResponse(parte); await pausa(30); }
            }
        },
        fechar: async () => aparelho.gatt.disconnect(),
    };
}

/** Escolha na lista do navegador: so funciona a partir de um clique. */
export async function escolher(tipo) {
    return tipo === 'ble'
        ? abrirBle(await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: SERVICOS }))
        : abrirSerial(await navigator.serial.requestPort());
}

/** Reabre sem clique a unica porta ja autorizada. Com BLE ou mais de uma porta, precisa do clique. */
export async function reabrir(tipo) {
    const portas = tipo === 'serial' && suporta('serial') ? await navigator.serial.getPorts() : [];
    return portas.length === 1 ? abrirSerial(portas[0]) : null;
}
