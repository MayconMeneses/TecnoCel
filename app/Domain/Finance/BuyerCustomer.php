<?php

namespace App\Domain\Finance;

use App\Domain\Customers\Models\Customer;
use Illuminate\Validation\ValidationException;

/**
 * Cliente comprador da venda (D-56): vem do cadastro da loja pelo public_id (escopo da loja; outra loja nao e achada)
 * e nunca e um cliente excluido. Vazio = venda sem cliente.
 */
final class BuyerCustomer
{
    public static function resolve(string $publicId): ?Customer
    {
        if ($publicId === '') {
            return null;
        }
        $cliente = preg_match('/^[0-9a-f-]{36}$/', $publicId) === 1
            ? Customer::query()->where('public_id', $publicId)->whereNull('anonymized_at')->first()
            : null;
        if ($cliente === null) {
            throw ValidationException::withMessages(['customer' => 'Escolha um cliente do cadastro desta loja.']);
        }

        return $cliente;
    }
}
