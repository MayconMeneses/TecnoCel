<?php

use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Finance\Actions\RecordAdjustment;
use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Reports\CreditLedger;
use App\Domain\Reports\CreditTimeline;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Livewire\Credit\Index;
use App\Livewire\ServiceOrders\Delivery;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-72, historico do fiado: casos de borda (revisao de 2026-12-01). OS no fiado quitada na propria OS, venda anulada,
// periodo invertido ou data invalida, isolamento entre lojas e pesquisa com curinga do LIKE.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return list<array<string, mixed>> */
function livroFiado(int $loja, string $situacao, string $busca = ''): array
{
    return F::em($loja, fn () => app(CreditLedger::class)->items($busca, $situacao));
}

it('OS no fiado quitada na propria OS sai de Em aberto e aparece em Pagos com a entrega, o pagamento e a quitacao', function () {
    $admin = X::admin();
    $os = X::agir($admin, M::aprovada($admin), T::CompleteService);
    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->set('receive', 'later')->set('deliveredToName', 'Maria da Silva')->set('credit', true)
            ->call('deliver')->assertHasNoErrors();
    });
    F::em(F::LOJA_A, fn () => app(RecordPayment::class)->handle($admin, $os->id, 'pix', '550,00', bin2hex(random_bytes(16))));

    $aberto = collect(livroFiado(F::LOJA_A, CreditLedger::OPEN))->firstWhere('orderId', $os->public_id);
    $pago = collect(livroFiado(F::LOJA_A, CreditLedger::PAID))->firstWhere('orderId', $os->public_id);
    expect($aberto)->toBeNull()->and($pago)->not->toBeNull()->and($pago['paid'])->toBeTrue()
        ->and($pago['amount']->toDecimalString())->toBe('550.00')->and($pago['closedAt'])->not->toBeNull();

    $tipos = array_column(F::em(F::LOJA_A, fn () => app(CreditTimeline::class)->for($pago)), 'kind');
    expect($tipos)->toBe(['compra', 'pagamento', 'quitado']);
});

it('abatimento na OS do fiado aparece no historico com o motivo; OS quitada so pelo abatimento tem data de quitacao', function () {
    $admin = X::admin();
    $entregar = function () use ($admin) {
        $os = X::agir($admin, M::aprovada($admin), T::CompleteService);
        F::em(F::LOJA_A, function () use ($admin, $os): void {
            $this->actingAs($admin);
            Livewire::test(Delivery::class, ['orderId' => $os->id])->set('receive', 'later')->set('deliveredToName', 'Maria da Silva')->set('credit', true)
                ->call('deliver')->assertHasNoErrors();
        });

        return $os;
    };
    $linha = fn ($os, string $situacao) => collect(livroFiado(F::LOJA_A, $situacao))->firstWhere('orderId', $os->public_id);
    $historico = fn (array $item) => F::em(F::LOJA_A, fn () => app(CreditTimeline::class)->for($item));

    $parcial = $entregar();
    Carbon::setTestNow(now()->addMinute());
    F::em(F::LOJA_A, fn () => app(RecordAdjustment::class)->handle($admin, $parcial->id, 'discount', '50,00', 'Desconto de cliente antigo'));
    Carbon::setTestNow();
    $item = $linha($parcial, CreditLedger::OPEN);
    $eventos = $historico($item);
    expect($item['balance']->toDecimalString())->toBe('500.00')
        ->and(array_column($eventos, 'kind'))->toBe(['compra', 'ajuste'])
        ->and($eventos[0]['amount']->toDecimalString())->toBe('550.00')
        ->and($eventos[1]['amount']->toDecimalString())->toBe('-50.00')
        ->and($eventos[1]['label'])->toBe('Abatimento na OS: Desconto de cliente antigo');

    // Abatimento antes da entrega ja entra no valor cobrado e nao vira evento.
    $antes = M::aprovada($admin);
    Carbon::setTestNow(now()->subMinutes(5));
    F::em(F::LOJA_A, fn () => app(RecordAdjustment::class)->handle($admin, $antes->id, 'discount', '30,00', 'Desconto na aprovação'));
    Carbon::setTestNow();
    $antes = X::agir($admin, $antes, T::CompleteService);
    F::em(F::LOJA_A, function () use ($admin, $antes): void {
        $this->actingAs($admin);
        Livewire::test(Delivery::class, ['orderId' => $antes->id])->set('receive', 'later')->set('deliveredToName', 'Maria da Silva')->set('credit', true)
            ->call('deliver')->assertHasNoErrors();
    });
    $eventosAntes = $historico($linha($antes, CreditLedger::OPEN));
    expect(array_column($eventosAntes, 'kind'))->toBe(['compra'])->and($eventosAntes[0]['amount']->toDecimalString())->toBe('520.00');

    $total = $entregar();
    Carbon::setTestNow(now()->addMinute());
    F::em(F::LOJA_A, fn () => app(RecordAdjustment::class)->handle($admin, $total->id, 'discount', '550,00', 'Cortesia da loja'));
    Carbon::setTestNow();
    $pago = $linha($total, CreditLedger::PAID);
    expect($pago)->not->toBeNull()->and($pago['closedAt'])->not->toBeNull()
        ->and(array_column($historico($pago), 'kind'))->toBe(['compra', 'ajuste', 'quitado']);
});

it('venda fiada anulada nao aparece em nenhuma situacao', function () {
    $atd = S::atendente();
    $admin = X::admin();
    $nome = 'Anulada Fiado '.bin2hex(random_bytes(2));
    $cliente = C::criar(F::LOJA_A, $nome);
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '80,00', '', 'pix',
        customer: $cliente->public_id, pagamento: new PaymentChoice(credit: true, paidNow: '0,00')));
    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $v->id, 'Lançada errado'));

    expect(F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('closed_reason')))->toBe('venda_anulada');
    foreach ([CreditLedger::OPEN, CreditLedger::PAID, CreditLedger::ALL] as $situacao) {
        expect(livroFiado(F::LOJA_A, $situacao, $nome))->toBe([]);
    }
});

it('periodo invertido, data invalida e situacao desconhecida nao quebram a tela', function () {
    $atd = S::atendente();
    $nome = 'Periodo Fiado '.bin2hex(random_bytes(2));
    $cliente = C::criar(F::LOJA_A, $nome);
    F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Cabo', '1', '30,00', '', 'pix',
        customer: $cliente->public_id, pagamento: new PaymentChoice(credit: true, paidNow: '0,00')));
    $hoje = now('America/Fortaleza')->format('Y-m-d');
    $amanha = now('America/Fortaleza')->addDay()->format('Y-m-d');
    F::em(F::LOJA_A, function () use ($atd, $nome, $hoje, $amanha): void {
        $this->actingAs($atd);
        Livewire::test(Index::class)->set('search', $nome)
            ->set('from', $amanha)->set('to', $hoje)->assertDontSee('Cabo')->assertSee('Ninguém com esse nome nesses filtros.')
            ->set('from', '')->set('to', '')->set('status', 'pagos')->assertSee('Ninguém com esse nome nesses filtros.')
            ->assertDontSee('com esse nome está devendo')->set('status', 'abertos')
            ->set('from', 'lixo')->set('to', '2026-13-45')->assertSee('Cabo')
            ->set('from', '')->set('to', '')->set('status', 'qualquer')->assertSee('Cabo');
    });
});

it('a loja B nao ve o fiado da loja A em nenhuma situacao; curinga na pesquisa nao lista todo mundo', function () {
    $atd = S::atendente();
    $nome = 'Isolado Fiado '.bin2hex(random_bytes(2));
    $cliente = C::criar(F::LOJA_A, $nome);
    F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Suporte', '1', '45,00', '', 'pix',
        customer: $cliente->public_id, pagamento: new PaymentChoice(credit: true, paidNow: '0,00')));

    expect(livroFiado(F::LOJA_A, CreditLedger::ALL, $nome))->toHaveCount(1);
    expect(collect(livroFiado(F::LOJA_B, CreditLedger::ALL))->pluck('customer')->all())->not->toContain($nome);
    expect(livroFiado(F::LOJA_A, CreditLedger::ALL, '%'))->toBe([])
        ->and(livroFiado(F::LOJA_A, CreditLedger::ALL, '_'))->toBe([]);
});
