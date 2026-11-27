<?php

use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Busca de cliente e de OS: um nome com numero ("Maria 2") procura o nome. Antes, os digitos do texto tambem
// procuravam telefone (e IMEI e numero da OS), trazendo todo cliente com aquele digito no telefone; com o limite de
// resultados da tela, o cliente procurado podia ficar de fora. Telefone, IMEI e numero so valem quando o texto nao tem letras.

it('nome com numero acha so o cliente pelo nome, mesmo com muitos telefones que tem o digito', function () {
    $marca = bin2hex(random_bytes(3));
    $procurado = C::criar(F::LOJA_A, "Procurado {$marca} 7");
    foreach (range(1, 7) as $i) {
        C::criar(F::LOJA_A, "Outro {$marca} {$i}x", "(85) 97777-777{$i}");
    }
    $admin = X::admin();

    $achados = F::em(F::LOJA_A, fn () => collect(app(SearchCustomers::class)->handle($admin, "Procurado {$marca} 7", 6)->items())->pluck('id')->all());

    expect($achados)->toBe([$procurado->id]);
});

it('so digitos continuam procurando o telefone do cliente', function () {
    $fim = (string) random_int(1000, 9999);
    $cliente = C::criar(F::LOJA_A, 'Telefone '.bin2hex(random_bytes(3)), "(85) 96{$fim[0]}{$fim[1]}{$fim[2]}-{$fim}");
    $admin = X::admin();

    $achados = F::em(F::LOJA_A, fn () => collect(app(SearchCustomers::class)->handle($admin, "96{$fim[0]}{$fim[1]}{$fim[2]}{$fim}", 50)->items())->pluck('id')->all());

    expect($achados)->toContain($cliente->id);
});

it('na lista de OS, nome com numero nao traz a OS desse numero nem o telefone; so digitos traz', function () {
    $marca = bin2hex(random_bytes(3));
    $os = S::criar(F::LOJA_A);
    $outra = S::criar(F::LOJA_A, cliente: C::criar(F::LOJA_A, "Cliente {$marca} {$os->number}"));
    $admin = X::admin();
    $achar = fn (string $t) => F::em(F::LOJA_A, fn () => collect(app(SearchServiceOrders::class)->handle($admin, $t, porPagina: 100)->items())->pluck('id')->all());

    expect($achar("Cliente {$marca} {$os->number}"))->toBe([$outra->id])
        ->and($achar((string) $os->number))->toContain($os->id);
});
