<?php

use App\Domain\Stock\Barcode;

// D-50: codigo de barras como texto, com digito verificador nos numericos GS1 e Code 128 para o resto.

it('aceita EAN-13, EAN-8 e UPC-A validos e preserva zeros a esquerda', function () {
    expect(Barcode::normalize('7891000315507'))->toBe('7891000315507')
        ->and(Barcode::normalize('0012345678905'))->toBe('0012345678905')
        ->and(Barcode::normalize('96385074'))->toBe('96385074')
        ->and(Barcode::normalize('036000291452'))->toBe('036000291452');
});

it('recusa numero GS1 com digito verificador errado', function () {
    expect(Barcode::normalize('7891000315508'))->toBeNull()->and(Barcode::normalize('96385075'))->toBeNull();
});

it('tira o Enter e o Tab do leitor e os espacos das pontas', function () {
    expect(Barcode::normalize("  7891000315507\r\n"))->toBe('7891000315507')->and(Barcode::normalize("ABC-123\t"))->toBe('ABC-123');
});

it('aceita Code 128 (ASCII visivel ate 48) e IMEI de 15 digitos como texto', function () {
    expect(Barcode::normalize('PEL-3D-IP13'))->toBe('PEL-3D-IP13')
        ->and(Barcode::normalize('490154203237518'))->toBe('490154203237518')
        ->and(Barcode::normalize(str_repeat('A', 49)))->toBeNull()
        ->and(Barcode::normalize('código'))->toBeNull()
        ->and(Barcode::normalize('<script>'))->toBe('<script>')   // e so texto: a tela escapa na saida
        ->and(Barcode::normalize(''))->toBeNull();
});
