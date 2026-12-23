<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Actions\VoidServiceOrderCost;
use App\Domain\Finance\Enums\CostKind;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Stock\Actions\ArchiveStockItem;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\Models\StockMovement;
use App\Livewire\Finance\Costs;
use App\Livewire\Stock\Show;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\StockFixture as E;
use Tests\Support\TransitionFixture as X;

// D-100: a peca lancada no custo da OS sai do estoque na mesma transacao; anular o custo devolve.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function usarPeca(User $ator, ServiceOrder $os, StockItem $item, string $qtd = '1', string $valor = ''): ServiceOrderCost
{
    return F::em($os->store_id, fn () => app(RecordServiceOrderCost::class)->handle($ator, $os->id, '', '', $qtd, $valor, $item->public_id));
}

function devolverPeca(User $ator, ServiceOrderCost $c): ServiceOrderCost
{
    return F::em($c->store_id, fn () => app(VoidServiceOrderCost::class)->handle($ator, $c->id, 'Peça errada'));
}

it('usar a peca grava o custo com nome e valor do cadastro e baixa o saldo; anular devolve uma vez so', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    $item = E::item($admin, 5, 'part', custo: '20,00');

    $c = usarPeca($admin, $os, $item, '2');
    expect($c->kind)->toBe(CostKind::Part)->and($c->description)->toBe($item->name)->and($c->amount->toDecimalString())->toBe('40.00')
        ->and($c->stock_item_id)->toBe($item->id)->and(E::saldo($item))->toBe(3);
    $mov = F::em(F::LOJA_A, fn () => StockMovement::query()->where('service_order_cost_id', $c->id)->sole());
    expect($mov->type)->toBe(MovementType::OrderUse)->and($mov->quantity_delta)->toBe(-2)->and($mov->recorded_by_user_id)->toBe($admin->id);

    devolverPeca($admin, $c);
    expect(E::saldo($item))->toBe(5);
    expect(fn () => devolverPeca($admin, $c))->toThrow(ValidationException::class, 'já foi anulado');
    expect(E::saldo($item))->toBe(5);
});

it('valor digitado vale mais que o do cadastro; sem custo cadastrado o valor e obrigatorio', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    expect(usarPeca($admin, $os, E::item($admin, 3, 'accessory'), '1', '33,90')->amount->toDecimalString())->toBe('33.90');

    $semCusto = E::item($admin, 3, 'part', custo: '');
    expect(fn () => usarPeca($admin, $os, $semCusto))->toThrow(ValidationException::class);
    expect(E::saldo($semCusto))->toBe(3);
});

it('sem saldo nada e gravado: nem custo nem movimento', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    $item = E::item($admin, 1, 'part');

    expect(fn () => usarPeca($admin, $os, $item, '2'))->toThrow(ValidationException::class, 'Estoque insuficiente');
    expect(E::saldo($item))->toBe(1)
        ->and(F::em(F::LOJA_A, fn () => ServiceOrderCost::query()->where('service_order_id', $os->id)->count()))->toBe(0);
    usarPeca($admin, $os, $item);
    expect(fn () => usarPeca($admin, $os, $item))->toThrow(ValidationException::class, 'Sem estoque');
});

it('aparelho, item arquivado, item de outra loja e codigo invalido sao recusados', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    $arquivado = E::item($admin, 1, 'part');
    usarPeca($admin, $os, $arquivado);
    F::em(F::LOJA_A, fn () => app(ArchiveStockItem::class)->handle($admin, $arquivado->id));
    $deFora = E::item(X::admin(F::LOJA_B), 5, 'part');

    foreach ([E::aparelho($admin), $arquivado, $deFora] as $item) {
        expect(fn () => usarPeca($admin, $os, $item))->toThrow(ValidationException::class, 'Escolha uma peça');
    }
    expect(fn () => F::em(F::LOJA_A, fn () => app(RecordServiceOrderCost::class)->handle($admin, $os->id, 'part', 'x', '1', '1,00', 'abc')))
        ->toThrow(ValidationException::class, 'Escolha uma peça');
    expect(E::saldo($deFora))->toBe(5);
});

it('o banco recusa dois usos do mesmo custo, tipo sem custo e troca do item no custo', function () {
    $admin = X::admin();
    $item = E::item($admin, 5, 'part');
    $c = usarPeca($admin, X::os(F::LOJA_A, X::tecnico()), $item);
    $linha = ['store_id' => F::LOJA_A, 'stock_item_id' => $item->id, 'type' => 'order_use', 'quantity_delta' => -1, 'recorded_by_user_id' => $admin->id];

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('stock_movements')->insert([...$linha, 'service_order_cost_id' => $c->id])))->toThrow(QueryException::class, 'order_use_once')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::table('stock_movements')->insert($linha)))->toThrow(QueryException::class, 'type_check')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::table('stock_movements')->insert([...$linha, 'type' => 'sale', 'service_order_cost_id' => $c->id])))->toThrow(QueryException::class, 'type_check')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_costs')->where('id', $c->id)->update(['stock_item_id' => null])))->toThrow(QueryException::class);
});

it('tela: escolher a peca some com a descricao, lanca, mostra a OS no historico do item e anula devolvendo', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    $item = E::item($admin, 2, 'part');

    F::em(F::LOJA_A, function () use ($admin, $os, $item): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Costs::class, ['orderId' => $os->id])->assertSee('Peça do estoque')->assertSeeHtml('id="cost-description"')
            ->set('stockItem', $item->public_id)->assertDontSeeHtml('id="cost-description"')
            ->call('record')->assertHasNoErrors()->assertSee('A peça saiu do estoque')->assertSee('do estoque')->assertSet('stockItem', '');
        expect($item->fresh()->balance())->toBe(1);
        Livewire::test(Show::class, ['item' => $item->public_id])->assertSee('Usado em conserto')->assertSee($os->protocol());

        $custo = ServiceOrderCost::query()->where('service_order_id', $os->id)->sole();
        $tela->set("voidReasons.{$custo->id}", 'Peça errada')->call('void', $custo->id)->assertSee('A peça voltou ao estoque');
        expect($item->fresh()->balance())->toBe(2);
    });
});
