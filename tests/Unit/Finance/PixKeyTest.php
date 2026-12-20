<?php

use App\Domain\Finance\Pix\PixKey;

// Chave Pix no formato do diretorio do Banco Central: o celular sem +55 gerava QR com chave inexistente (dono,
// 2026-12-20: "Chave Pix vinculado ao QRCode nao existe"). Dados sinteticos; CPF e CNPJ de exemplo com digito valido.

it('celular com DDD em qualquer escrita vira +55 DDD numero', function (string $digitado) {
    expect(PixKey::normalize('celular', $digitado))->toBe('+5588999401565');
})->with(['88999401565', '(88) 99940-1565', '+55 88 99940-1565', '5588999401565', ' 88 9 9940 1565 ']);

it('celular sem DDD, curto ou com DDD invalido e recusado', function (string $digitado) {
    expect(fn () => PixKey::normalize('celular', $digitado))->toThrow(InvalidArgumentException::class, 'Celular inválido');
})->with(['999401565', '0899940156', '08999401565', '889994015651', '']);

it('CPF: aceita com ou sem pontuacao e confere os digitos', function () {
    expect(PixKey::normalize('cpf', '529.982.247-25'))->toBe('52998224725')
        ->and(PixKey::normalize('cpf', '52998224725'))->toBe('52998224725');
    foreach (['52998224724', '11111111111', '88999401565', '5299822472'] as $ruim) {
        expect(fn () => PixKey::normalize('cpf', $ruim))->toThrow(InvalidArgumentException::class, 'CPF inválido');
    }
});

it('CNPJ: numerico e alfanumerico, com digitos conferidos', function () {
    expect(PixKey::normalize('cnpj', '11.222.333/0001-81'))->toBe('11222333000181')
        ->and(PixKey::normalize('cnpj', '12.ABC.345/01DE-35'))->toBe('12ABC34501DE35');
    foreach (['11222333000182', '00000000000000', '1122233300018'] as $ruim) {
        expect(fn () => PixKey::normalize('cnpj', $ruim))->toThrow(InvalidArgumentException::class, 'CNPJ inválido');
    }
});

it('e-mail fica em minusculas; aleatoria precisa ser UUID', function () {
    expect(PixKey::normalize('email', ' Loja@Exemplo.COM '))->toBe('loja@exemplo.com')
        ->and(PixKey::normalize('aleatoria', '0A1B2C3D-4E5F-4A6B-8C7D-9E0F1A2B3C4D'))->toBe('0a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d');
    expect(fn () => PixKey::normalize('email', 'loja@'))->toThrow(InvalidArgumentException::class, 'E-mail inválido')
        ->and(fn () => PixKey::normalize('email', 'chave com espaco'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => PixKey::normalize('aleatoria', '0a1b2c3d4e5f'))->toThrow(InvalidArgumentException::class, 'Chave aleatória inválida')
        ->and(fn () => PixKey::normalize('', 'loja@exemplo.com'))->toThrow(InvalidArgumentException::class, 'Escolha o tipo');
});

it('tipo da chave gravada: reconhece as validas e marca a antiga sem +55 como fora do formato', function () {
    expect(PixKey::typeOf('+5588999401565'))->toBe('celular')
        ->and(PixKey::typeOf('52998224725'))->toBe('cpf')
        ->and(PixKey::typeOf('11222333000181'))->toBe('cnpj')
        ->and(PixKey::typeOf('loja@exemplo.com'))->toBe('email')
        ->and(PixKey::typeOf('0a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d'))->toBe('aleatoria')
        ->and(PixKey::typeOf('88999401565'))->toBeNull()
        ->and(PixKey::isValid('88999401565'))->toBeFalse();
});
