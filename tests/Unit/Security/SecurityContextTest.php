<?php

use App\Domain\Stores\Data\PlatformInput;
use App\Support\Security\SecurityContext;

it('aceita contexto plano com identificadores e contagens', function () {
    expect(SecurityContext::clean(['operator' => 'maycon', 'store_id' => 3, 'ok' => true, 'x' => null]))
        ->toBe(['operator' => 'maycon', 'store_id' => 3, 'ok' => true, 'x' => null]);
});

it('recusa chaves de segredo e de dado pessoal, valores com e-mail ou telefone e contexto grande', function () {
    foreach (['senha', 'new_password', 'access_token', 'cookie', 'authorization', 'cpf', 'customer_name', 'phone', 'body', 'Chave'] as $chave) {
        expect(fn () => SecurityContext::clean([$chave => 'a']))->toThrow(InvalidArgumentException::class);
    }
    foreach (['a@b.co', '(11) 98765-4321', '12345678901', str_repeat('x', 201)] as $valor) {
        expect(fn () => SecurityContext::clean(['nota' => $valor]))->toThrow(InvalidArgumentException::class);
    }
    expect(fn () => SecurityContext::clean(['lista' => [1]]))->toThrow(InvalidArgumentException::class);
});

it('PlatformInput valida nome, operador, motivo e id com lista permitida', function () {
    expect(PlatformInput::name('  Loja   do Zé & Cia. '))->toBe('Loja do Zé & Cia.')
        ->and(PlatformInput::operator('maycon.m'))->toBe('maycon.m')
        ->and(PlatformInput::reason(' inadimplencia '))->toBe('inadimplencia')
        ->and(PlatformInput::storeId('42'))->toBe(42);

    foreach (['', 'a', "Loja'; DROP TABLE stores;--", 'Loja%', 'Loja_x', '<b>x</b>', str_repeat('a', 121)] as $nome) {
        expect(fn () => PlatformInput::name($nome))->toThrow(InvalidArgumentException::class);
    }
    foreach ([null, '', 'a', 'maycon m', 'a@b.com', str_repeat('a', 41)] as $op) {
        expect(fn () => PlatformInput::operator($op))->toThrow(InvalidArgumentException::class);
    }
    foreach ([null, 'x', "linha\nquebrada"] as $motivo) {
        expect(fn () => PlatformInput::reason($motivo))->toThrow(InvalidArgumentException::class);
    }
    foreach (['0', '-1', '1.5', 'abc', '1 OR 1=1', '', '007', [1]] as $id) {
        expect(fn () => PlatformInput::storeId($id))->toThrow(InvalidArgumentException::class);
    }
});
