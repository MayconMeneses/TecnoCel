<?php

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Stock\Actions\AdjustStock;
use App\Domain\Stock\Actions\ArchiveStockItem;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Domain\Stock\Actions\FindStockItemByCode;
use App\Domain\Stock\Actions\RecordStockEntry;
use App\Domain\Stock\Actions\UpdateStockItem;
use App\Domain\Stock\Models\StockItem;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-50: estoque com livro de movimentos; venda do estoque baixa na mesma transacao e a anulacao devolve.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function venderDoEstoque(User $ator, StockItem $item, string $qtd = '1', string $preco = '50,00'): StoreSale
{
    return F::em($ator->store_id, fn () => app(RecordStoreSale::class)->handle($ator, 'accessory', '', $qtd, $preco, '', 'pix', [], $item->public_id));
}

it('cadastro faz a entrada inicial; entrada soma; o custo informado vira o custo do item', function () {
    $admin = X::admin();
    $item = K::item($admin, 5);
    expect(K::saldo($item))->toBe(5);

    F::em(F::LOJA_A, fn () => app(RecordStockEntry::class)->handle($admin, $item->id, '3', '22,50'));
    expect(K::saldo($item))->toBe(8)
        ->and(F::em(F::LOJA_A, fn () => $item->refresh()->unit_cost?->format()))->toBe('R$ 22,50');
});

it('venda do estoque: tipo, nome e custo vem do item; baixa a quantidade; anular devolve uma vez so', function () {
    $admin = X::admin();
    $item = K::item($admin, 5, custo: '20,00');
    $venda = venderDoEstoque($admin, $item, '2');

    expect($venda->stock_item_id)->toBe($item->id)->and($venda->description)->toBe($item->name)
        ->and($venda->cost_amount?->format())->toBe('R$ 40,00')->and(K::saldo($item))->toBe(3);

    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $venda->id, 'Lançada errado'));
    expect(K::saldo($item))->toBe(5)
        ->and(fn () => F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $venda->id, 'De novo')))->toThrow(ValidationException::class);
    expect(K::saldo($item))->toBe(5);
});

it('nao vende mais do que tem; nada e gravado', function () {
    $admin = X::admin();
    $item = K::item($admin, 2);
    $antes = F::em(F::LOJA_A, fn () => StoreSale::query()->count());

    expect(fn () => venderDoEstoque($admin, $item, '3'))->toThrow(ValidationException::class, 'Estoque insuficiente');
    expect(K::saldo($item))->toBe(2)->and(F::em(F::LOJA_A, fn () => StoreSale::query()->count()))->toBe($antes);
});

it('aparelho: uma unidade, IMEI unico; vender zera; IMEI do estoque nao vende avulso', function () {
    $admin = X::admin();
    $imei = K::imei();
    $cel = K::aparelho($admin, $imei);
    expect(K::saldo($cel))->toBe(1)->and($cel->name)->toBe('Samsung Galaxy A15 128 GB');

    expect(fn () => K::aparelho($admin, $imei))->toThrow(ValidationException::class, 'IMEI');
    expect(fn () => F::em(F::LOJA_A, fn () => app(RecordStockEntry::class)->handle($admin, $cel->id, '1', '')))->toThrow(ValidationException::class, 'cada aparelho');
    $avulsa = fn () => F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'device', '', '1', '1.400,00', '', 'pix', ['brand' => 'Samsung', 'model' => 'A15', 'condition' => 'used', 'imei' => $imei]));
    expect($avulsa)->toThrow(ValidationException::class, 'está no estoque');

    $venda = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', '', '1', '1.500,00', '', 'pix', [], $cel->public_id));
    expect($venda->kind->value)->toBe('device')->and($venda->device_imei)->toBe($imei)->and($venda->device_condition?->value)->toBe('used')
        ->and(K::saldo($cel))->toBe(0);
    // Aparelho que volta para a loja entra no mesmo item.
    F::em(F::LOJA_A, fn () => app(RecordStockEntry::class)->handle($admin, $cel->id, '1', '800,00'));
    expect(K::saldo($cel))->toBe(1);
});

it('venda avulsa de aparelho exige marca, modelo e estado e quantidade 1', function () {
    $admin = X::admin();
    $vender = fn (array $d, string $q = '1') => F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'device', '', $q, '900,00', '', 'pix', $d));

    try {
        $vender([]);
        $this->fail('devia recusar');
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toContain('deviceBrand', 'deviceModel', 'deviceCondition');
    }
    expect(fn () => $vender(['brand' => 'Motorola', 'model' => 'G54', 'condition' => 'new'], '2'))->toThrow(ValidationException::class, 'um por vez');
    $v = $vender(['brand' => 'Motorola', 'model' => 'G54', 'condition' => 'new', 'imei' => '', 'storage' => '256 GB']);
    expect($v->description)->toBe('Motorola G54 256 GB')->and($v->stock_item_id)->toBeNull();
});

it('codigo de barras: unico na loja, invalido recusado, achado por igualdade exata; IMEI acha o aparelho', function () {
    $admin = X::admin();
    $codigo = K::ean13();
    $item = K::item($admin, 1, barcode: $codigo);
    $cel = K::aparelho($admin);
    $achar = fn (string $c) => F::em(F::LOJA_A, fn () => app(FindStockItemByCode::class)->handle($admin, $c)?->id);

    expect($item->barcode)->toBe($codigo)->and($achar($codigo."\r"))->toBe($item->id)->and($achar(substr($codigo, 1)))->toBeNull()
        ->and($achar($cel->device_imei))->toBe($cel->id)->and($achar('nao-existe-'.bin2hex(random_bytes(3))))->toBeNull();
    expect(fn () => K::item($admin, 1, barcode: $codigo))->toThrow(ValidationException::class, 'já está em outro item')
        ->and(fn () => K::item($admin, 1, barcode: '7891000315508'))->toThrow(ValidationException::class, 'inválido');
    $outro = K::item($admin, 1);
    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateStockItem::class)->handle($admin, $outro->id, '', '', '', $codigo)))->toThrow(ValidationException::class, 'já está em outro item');
});

it('ajuste: so administrador, com senha recente e motivo; saldo nunca negativo', function () {
    $admin = X::admin();
    $atendente = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $item = K::item($admin, 3);
    $ajustar = fn ($u, string $d, string $m = 'Quebrou no balcão') => F::em(F::LOJA_A, fn () => app(AdjustStock::class)->handle($u, $item->id, $d, $m));

    expect(fn () => $ajustar($atendente, '-1'))->toThrow(AuthorizationException::class)
        ->and(fn () => $ajustar($admin, '-5'))->toThrow(ValidationException::class, 'insuficiente')
        ->and(fn () => $ajustar($admin, '-1', ''))->toThrow(ValidationException::class, 'motivo');
    $ajustar($admin, '-1');
    expect(K::saldo($item))->toBe(2);
    R::senhaVencida();
    expect(fn () => $ajustar($admin, '-1'))->toThrow(RecentPasswordRequiredException::class);
});

it('arquivar so com saldo zero; entrada reativa', function () {
    $admin = X::admin();
    $item = K::item($admin, 1);
    $arquivar = fn () => F::em(F::LOJA_A, fn () => app(ArchiveStockItem::class)->handle($admin, $item->id));

    expect($arquivar)->toThrow(ValidationException::class, 'zerado');
    venderDoEstoque($admin, $item);
    expect($arquivar()->archived_at)->not->toBeNull()
        ->and(fn () => venderDoEstoque($admin, $item))->toThrow(ValidationException::class, 'Escolha um item');
    F::em(F::LOJA_A, fn () => app(RecordStockEntry::class)->handle($admin, $item->id, '2', ''));
    expect(F::em(F::LOJA_A, fn () => $item->refresh()->archived_at))->toBeNull();
});

it('tecnico nao acessa o estoque; item de outra loja nao e achado', function () {
    $tec = X::tecnico();
    $admin = X::admin();
    $adminB = X::admin(F::LOJA_B);
    $itemB = K::item($adminB, 2);

    expect(fn () => F::em(F::LOJA_A, fn () => app(CreateStockItem::class)->handle($tec, ['kind' => 'part', 'name' => 'Tela', 'quantity' => '1'])))->toThrow(AuthorizationException::class)
        ->and(fn () => F::em(F::LOJA_A, fn () => app(FindStockItemByCode::class)->handle($tec, '123')))->toThrow(AuthorizationException::class)
        ->and(fn () => venderDoEstoque($admin, $itemB))->toThrow(ValidationException::class, 'Escolha um item')
        ->and(K::saldo($itemB))->toBe(2);
});
