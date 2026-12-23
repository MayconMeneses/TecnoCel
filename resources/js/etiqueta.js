// D-104: endereco da ordem lido no QR Code da etiqueta. So aceita a tela de uma ordem deste mesmo sistema: um QR
// qualquer (propaganda, Pix, outro site) e ignorado e a camera segue procurando.
export function enderecoDaOrdem(texto) {
    if (!URL.canParse(texto)) return null;
    const { origin, pathname } = new URL(texto);

    return origin === location.origin && /^\/ordens\/[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i.test(pathname) ? pathname : null;
}
