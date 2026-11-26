<?php

use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderCounter;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-58: protocolo "numero/ano" (001/26). A contagem recomeca em 1 no primeiro protocolo de cada ano, no fuso da loja,
// e cada loja tem a sua. O numero aparece no titulo da OS, nas listas, no relatorio e na auditoria.

/** Roda $passo com o contador das lojas guardado e devolvido no fim, para nao deixar o ano "do futuro" para outros testes. */
/** Primeiro ano (depois do atual) sem nenhuma OS nas lojas A e B: o teste nao depende de rodadas anteriores. */
function anoSemOs(): int
{
    $maior = fn (int $loja): int => (int) F::em($loja, fn () => DB::table('service_orders')->max('number_year'));

    return max(CarbonImmutable::now('America/Fortaleza')->year, $maior(F::LOJA_A), $maior(F::LOJA_B)) + 1;
}

function comContadorPreservado(callable $passo): void
{
    $ler = fn (int $loja) => F::em($loja, fn () => DB::table('store_settings')->select('last_service_order_number', 'service_order_number_year')->first());
    $antes = [F::LOJA_A => $ler(F::LOJA_A), F::LOJA_B => $ler(F::LOJA_B)];
    try {
        $passo();
    } finally {
        test()->travelBack();
        foreach ($antes as $loja => $linha) {
            F::em($loja, fn () => $linha === null
                ? DB::table('store_settings')->update(['service_order_number_year' => CarbonImmutable::now('America/Fortaleza')->year])
                : DB::table('store_settings')->update((array) $linha));
        }
    }
}

it('formata o protocolo com tres digitos e o ano com dois', function () {
    expect(ServiceOrder::formatProtocol(1, 2026))->toBe('001/26')
        ->and(ServiceOrder::formatProtocol(45, 2027))->toBe('045/27')
        ->and(ServiceOrder::formatProtocol(1234, 2030))->toBe('1234/30')
        ->and(ServiceOrder::formatProtocol(7, 2100))->toBe('007/00');
});

it('a OS aberta mostra o protocolo do ano corrente', function () {
    $os = S::criar(F::LOJA_A);
    $ano = CarbonImmutable::now('America/Fortaleza')->year;

    expect($os->number_year)->toBe($ano)
        ->and($os->protocol())->toBe(str_pad((string) $os->number, 3, '0', STR_PAD_LEFT).'/'.substr((string) $ano, -2))
        ->and(F::em(F::LOJA_A, fn () => (int) ServiceOrder::query()->whereKey($os->id)->value('number_year')))->toBe($ano);
});

it('na virada do ano (fuso da loja) a contagem recomeca em 001 e segue em sequencia', function () {
    comContadorPreservado(function (): void {
        $ator = S::atendente();
        $ano = anoSemOs();
        $yy = fn (int $a): string => substr((string) $a, -2);

        $this->travelTo(CarbonImmutable::parse($ano.'-01-01 00:05', 'America/Fortaleza'));
        $primeira = S::criar(F::LOJA_A, ator: $ator);
        $segunda = S::criar(F::LOJA_A, ator: $ator);
        // 31/12 as 23h50 em Fortaleza ja e 1/1 em UTC: o protocolo ainda e do ano que termina.
        $this->travelTo(CarbonImmutable::parse($ano.'-12-31 23:50', 'America/Fortaleza'));
        $ultima = S::criar(F::LOJA_A, ator: $ator);
        $this->travelTo(CarbonImmutable::parse(($ano + 1).'-01-01 00:05', 'America/Fortaleza'));
        $novoAno = S::criar(F::LOJA_A, ator: $ator);
        // Relogio que volta para o ano anterior: segue do maior numero daquele ano, sem repetir protocolo.
        $this->travelTo(CarbonImmutable::parse($ano.'-12-31 23:55', 'America/Fortaleza'));
        $atrasada = S::criar(F::LOJA_A, ator: $ator);

        expect($primeira->protocol())->toBe('001/'.$yy($ano))->and($segunda->protocol())->toBe('002/'.$yy($ano))
            ->and($ultima->protocol())->toBe('003/'.$yy($ano))->and($novoAno->protocol())->toBe('001/'.$yy($ano + 1))
            ->and($atrasada->protocol())->toBe('004/'.$yy($ano))
            ->and(F::em(F::LOJA_A, fn () => ServiceOrderCounter::query()->firstOrFail()->service_order_number_year))->toBe($ano);
    });
});

it('cada loja tem a propria contagem do ano', function () {
    comContadorPreservado(function (): void {
        $ano = anoSemOs();
        $this->travelTo(CarbonImmutable::parse($ano.'-03-10 08:00', 'America/Fortaleza'));
        $a1 = S::criar(F::LOJA_A);
        $b1 = S::criar(F::LOJA_B);
        $a2 = S::criar(F::LOJA_A);

        expect([$a1->number, $b1->number, $a2->number])->toBe([1, 1, 2])
            ->and([$a1->number_year, $b1->number_year, $a2->number_year])->toBe([$ano, $ano, $ano]);
    });
});

it('o banco aceita o mesmo numero em anos diferentes e recusa repetido no mesmo ano', function () {
    $os = S::criar(F::LOJA_A);
    $ator = S::atendente();

    F::em(F::LOJA_A, function () use ($os, $ator): void {
        $outroAno = S::linha(F::LOJA_A, $os->customer_id, $ator->id, ['number' => $os->number, 'number_year' => $os->number_year - 1]);
        expect(DB::table('service_orders')->insert($outroAno))->toBeTrue();

        $mesmoAno = S::linha(F::LOJA_A, $os->customer_id, $ator->id, ['number' => $os->number, 'number_year' => $os->number_year]);
        expect(fn () => DB::table('service_orders')->insert($mesmoAno))->toThrow(QueryException::class, 'service_orders_store_year_number_unique');
    });
});

it('a busca acha a OS por "numero/ano", com ou sem zeros, e nao confunde com o mesmo numero de outro ano', function () {
    $os = S::criar(F::LOJA_A);
    $ator = S::atendente();
    $outroAno = F::em(F::LOJA_A, function () use ($os, $ator): int {
        DB::table('service_orders')->insert(S::linha(F::LOJA_A, $os->customer_id, $ator->id, ['number' => $os->number, 'number_year' => $os->number_year - 1]));

        return (int) DB::table('service_orders')->where('number', $os->number)->where('number_year', $os->number_year - 1)->value('id');
    });
    $admin = X::admin();
    $achar = fn (string $texto) => F::em(F::LOJA_A, fn () => collect(app(SearchServiceOrders::class)->handle($admin, $texto, porPagina: 50)->items())->pluck('id')->all());

    $curto = $os->number.'/'.substr((string) $os->number_year, -2);
    expect($achar($os->protocol()))->toContain($os->id)->not->toContain($outroAno)
        ->and($achar($curto))->toContain($os->id)->not->toContain($outroAno)
        ->and($achar($os->number.'/'.$os->number_year))->toContain($os->id)
        ->and($achar((string) $os->number))->toContain($os->id)->toContain($outroAno);
});
