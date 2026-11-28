<?php

use App\Domain\Finance\Pix\PixBrCode;
use App\Domain\Finance\Pix\PixQrImage;
use App\Support\Money\Money;

// D-67: Pix copia e cola no padrao BR Code do Banco Central. O exemplo oficial do Manual de Padroes para Iniciacao do
// Pix (chave aleatoria, Fulano de Tal, BRASILIA, sem valor) tem que sair igual, com o CRC 1D3D.
it('gera exatamente o exemplo oficial do Banco Central (QR estatico sem valor)', function () {
    expect(PixBrCode::build('123e4567-e12b-12d1-a456-426655440000', 'Fulano de Tal', 'BRASILIA'))
        ->toBe('00020126580014br.gov.bcb.pix0136123e4567-e12b-12d1-a456-4266554400005204000053039865802BR5913Fulano de Tal6008BRASILIA62070503***63041D3D');
});

it('o CRC segue o CRC16-CCITT (0x1021, inicio 0xFFFF): "123456789" da 29B1', function () {
    expect(PixBrCode::crc16('123456789'))->toBe('29B1');
});

it('com o valor da venda entra o campo 54 com ponto, e o CRC fecha o texto inteiro', function () {
    $pix = PixBrCode::build('123e4567-e12b-12d1-a456-426655440000', 'Fulano de Tal', 'BRASILIA', Money::fromDecimalString('100.50'));

    expect($pix)->toContain('53039865406100.505802BR')
        ->and(substr($pix, -4))->toBe(PixBrCode::crc16(substr($pix, 0, -4)));
});

it('nome e cidade sem acento e no limite do padrao (25 e 15); chave vazia recusada', function () {
    $pix = PixBrCode::build('loja@exemplo.com', 'Assistência Técnica São José do Ribamar', 'São José do Ribamar');

    expect($pix)->toContain('5925Assistencia Tecnica Sao J6015')->toContain('6015Sao Jose do Rib62')
        ->and(fn () => PixBrCode::build('  ', 'Loja', 'Fortaleza'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => PixBrCode::build('chave', 'Loja', 'Fortaleza', null, 'com espaco'))->toThrow(InvalidArgumentException::class);
});

it('desenha o QR Code em SVG como data URI, sem servico de fora', function () {
    $uri = PixQrImage::dataUri(PixBrCode::build('loja@exemplo.com', 'Loja', 'Fortaleza', Money::fromDecimalString('10.00')));
    $svg = base64_decode(substr($uri, strlen('data:image/svg+xml;base64,')), true);

    expect($uri)->toStartWith('data:image/svg+xml;base64,')->and($svg)->toContain('<svg')->not->toContain('http://example')
        ->and(strlen((string) $svg))->toBeGreaterThan(1000);
});
