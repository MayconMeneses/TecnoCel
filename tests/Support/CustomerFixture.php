<?php

namespace Tests\Support;

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Str;

/** Clientes sinteticos por loja. */
final class CustomerFixture
{
    /** Autentica o usuario nas proximas requisicoes HTTP do teste (sessao com senha recente). */
    public static function como(User $user): void
    {
        test()->withSession(AuthFixture::sessaoDe($user))->actingAs($user);
    }

    public static function criar(int $loja = RlsFixture::LOJA_A, ?string $nome = null, string $telefone = '(85) 99999-0000', ?string $notas = null): Customer
    {
        return RlsFixture::em($loja, function () use ($nome, $telefone, $notas): Customer {
            $c = new Customer;
            $c->forceFill([
                'public_id' => (string) Str::uuid(),
                'name' => $nome ?? 'Cliente '.bin2hex(random_bytes(4)),
                'phone' => $telefone,
                'phone_digits' => '55'.preg_replace('/\D+/', '', $telefone),
                'notes' => $notas,
            ])->save();

            return $c;
        });
    }
}
