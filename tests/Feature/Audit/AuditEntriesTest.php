<?php

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Customers\Actions\CreateCustomer;
use App\Domain\Customers\Actions\UpdateCustomer;
use App\Domain\Customers\Data\CustomerData;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Settings\Actions\UpdateStoreSettings;
use App\Domain\Stock\Actions\ArchiveStockItem;
use App\Domain\Stock\Actions\UpdateStockItem;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-55: as alteracoes de cadastro que nao tinham historico ficam em audit_entries, com quem fez e quando; de cliente,
// so o nome do campo (nunca o valor).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function ultimaAuditoria(int $loja, string $acao, ?int $alvo = null): ?AuditEntry
{
    return F::em($loja, fn () => AuditEntry::query()->where('action', $acao)->when($alvo !== null, fn ($q) => $q->where('subject_id', $alvo))->orderByDesc('id')->first());
}

it('cliente: cadastro e edicao registram quem e quais campos, sem guardar nome nem telefone', function () {
    $admin = X::admin();
    $nome = 'Maria Auditada '.bin2hex(random_bytes(3));
    $c = F::em(F::LOJA_A, fn () => app(CreateCustomer::class)->handle($admin, CustomerData::make($nome, '(85) 98888-1234', '', '')));
    $criado = ultimaAuditoria(F::LOJA_A, 'customer_created', $c->id);
    expect($criado?->user_id)->toBe($admin->id)->and($criado?->subject_public_id)->toBe($c->public_id)
        ->and($criado?->changes['campos'] ?? [])->toContain('name', 'phone');

    $novo = 'Maria Trocada '.bin2hex(random_bytes(3));
    F::em(F::LOJA_A, fn () => app(UpdateCustomer::class)->handle($admin, $c->id, CustomerData::make($novo, '(85) 98888-1234', '', 'cliente fiel')));
    $editado = ultimaAuditoria(F::LOJA_A, 'customer_updated', $c->id);
    $json = json_encode($editado?->changes);
    expect($editado?->changes)->toBe(['campos' => ['name', 'notes']])
        ->and($json)->not->toContain('Maria')->not->toContain('98888')->not->toContain('fiel')
        ->and($editado?->subject_label)->toBeNull();
});

it('estoque: preco, custo e codigo com antes e depois; arquivamento; sem mudanca nao grava', function () {
    $admin = X::admin();
    $item = K::item($admin, 1, preco: '50,00', custo: '20,00');
    $codigo = K::ean13();
    F::em(F::LOJA_A, fn () => app(UpdateStockItem::class)->handle($admin, $item->id, '22,00', '55,00', '', $codigo));
    $a = ultimaAuditoria(F::LOJA_A, 'stock_item_updated', $item->id);
    expect($a?->changes)->toEqual([   // jsonb reordena as chaves
        'unit_cost' => ['de' => 'R$ 20,00', 'para' => 'R$ 22,00'],
        'sale_price' => ['de' => 'R$ 50,00', 'para' => 'R$ 55,00'],
        'barcode' => ['de' => null, 'para' => $codigo],
    ])->and($a?->subject_label)->toBe($item->name);

    $antes = F::em(F::LOJA_A, fn () => AuditEntry::query()->count());
    F::em(F::LOJA_A, fn () => app(UpdateStockItem::class)->handle($admin, $item->id, '22,00', '55,00', '', $codigo));
    expect(F::em(F::LOJA_A, fn () => AuditEntry::query()->count()))->toBe($antes);

    F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', '', '1', '55,00', '', 'pix', [], $item->public_id));
    F::em(F::LOJA_A, fn () => app(ArchiveStockItem::class)->handle($admin, $item->id));
    expect(ultimaAuditoria(F::LOJA_A, 'stock_item_archived', $item->id))->not->toBeNull();
});

it('dados da loja: nome fantasia com antes e depois; CNPJ, razao social, telefone e endereco so pelo nome', function () {
    $admin = X::admin();
    $nome = 'Loja Auditada '.bin2hex(random_bytes(2));
    F::em(F::LOJA_A, fn () => app(UpdateStoreSettings::class)->handle($admin, $nome, 'Razão Teste', '12.345.678/0001-90', '(85) 3333-4444', 'Rua A, 1'));
    $a = ultimaAuditoria(F::LOJA_A, 'store_settings_updated');
    expect($a?->changes['trade_name']['para'] ?? null)->toBe($nome)
        ->and(json_encode($a?->changes))->not->toContain('12.345.678')->not->toContain('3333-4444')->not->toContain('Rua A');
});

it('o gravador exige a transacao da alteracao (se a auditoria falhar, a alteracao tambem nao vale)', function () {
    $admin = X::admin();
    expect(fn () => app(RecordAuditEntry::class)->handle($admin, AuditAction::CustomerUpdated, 1, null, null, [], ['name' => 'x']))->toThrow(LogicException::class);
});

it('toda Action que altera cliente, item do estoque ou dados da loja chama o gravador (nao some em lote futuro)', function () {
    $raiz = dirname(__DIR__, 3).'/app/Domain/';
    foreach (['Customers/Actions/CreateCustomer', 'Customers/Actions/UpdateCustomer', 'Settings/Actions/UpdateStoreSettings', 'Stock/Actions/UpdateStockItem', 'Stock/Actions/ArchiveStockItem'] as $acao) {
        expect((string) file_get_contents($raiz.$acao.'.php'))->toContain('RecordAuditEntry');
    }
});
