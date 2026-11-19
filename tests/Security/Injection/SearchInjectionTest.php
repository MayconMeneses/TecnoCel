<?php

use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\Customers\Models\Customer;
use App\Domain\Reports\PeriodChoice;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use Illuminate\Support\Facades\DB;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// TM-04 (lote 6.1): texto de busca e parametro de relatorio nunca viram SQL. Payloads classicos e curingas do LIKE
// so casam como texto literal, nunca trazem dado de outra loja e nao quebram a consulta.
const PAYLOADS_SQL = ["' OR 1=1 --", "'; DROP TABLE customers; --", "%' OR '1'='1", '%', '_', '\\', "') UNION SELECT password FROM users --"];

it('busca de clientes: payload e curinga casam so como texto literal e nunca trazem a loja B', function () {
    $s = RF::sufixo();
    C::criar(F::LOJA_A, "Cliente 100% $s");
    C::criar(F::LOJA_B, "Cliente B $s");
    $admin = X::admin();

    foreach (PAYLOADS_SQL as $p) {
        $achados = F::em(F::LOJA_A, fn () => app(SearchCustomers::class)->handle($admin, $p, 500)->items());
        foreach ($achados as $c) {
            $digitos = preg_replace('/\D+/', '', $p);
            $casa = str_contains(mb_strtolower($c->name), mb_strtolower(trim($p))) || ($digitos !== '' && str_contains($c->phone_digits, $digitos));
            expect($c->store_id)->toBe(F::LOJA_A)->and($casa)->toBeTrue("'$p' trouxe {$c->name}");
        }
    }
    $porcento = F::em(F::LOJA_A, fn () => app(SearchCustomers::class)->handle($admin, "100% $s")->items());
    expect(array_map(fn (Customer $c) => $c->name, $porcento))->toBe(["Cliente 100% $s"])
        ->and(F::em(F::LOJA_A, fn () => app(SearchCustomers::class)->handle($admin, "100_ $s")->items()))->toBe([]);
});

it('busca de OS: payload e curinga nao trazem OS de outra loja nem quebram a consulta; a tabela continua la', function () {
    $s = RF::sufixo();
    S::criar(F::LOJA_A, [], C::criar(F::LOJA_A, "Dono 50% $s"));
    S::criar(F::LOJA_B, [], C::criar(F::LOJA_B, "Dono B $s"));
    $admin = X::admin();

    foreach (PAYLOADS_SQL as $p) {
        $ordens = F::em(F::LOJA_A, fn () => app(SearchServiceOrders::class)->handle($admin, $p, null, null, 500)->items());
        expect(collect($ordens)->every(fn ($o) => $o->store_id === F::LOJA_A))->toBeTrue("'$p' trouxe OS de outra loja");
    }
    $porcento = F::em(F::LOJA_A, fn () => app(SearchServiceOrders::class)->handle($admin, "50% $s")->items());
    expect(array_map(fn ($o) => $o->customer->name, $porcento))->toBe(["Dono 50% $s"])
        ->and(F::em(F::LOJA_A, fn () => DB::table('customers')->exists()))->toBeTrue();
});

it('parametros do relatorio com SQL sao recusados como periodo invalido, antes de qualquer consulta', function (array $entrada) {
    expect(fn () => PeriodChoice::parse($entrada))->toThrow(InvalidArgumentException::class);
})->with([
    'tipo' => [['tipo' => "mes' OR 1=1 --", 'ano' => '2026', 'mes' => '1']],
    'ano' => [['tipo' => 'ano', 'ano' => '2026 OR 1=1']],
    'mes' => [['tipo' => 'mes', 'ano' => '2026', 'mes' => '1; DROP TABLE payments']],
    'de' => [['tipo' => 'periodo', 'de' => "2026-01-01' OR '1'='1", 'ate' => '2026-01-31']],
    'ate' => [['tipo' => 'periodo', 'de' => '2026-01-01', 'ate' => '2026-01-31; --']],
]);
