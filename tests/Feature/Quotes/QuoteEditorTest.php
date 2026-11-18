<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Quotes\Editor;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// G2-03 (OS-012, OS-013): fluxo da tela; o total vem sempre do servidor, nunca do navegador.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('fluxo da tela: criar rascunho, preencher, ver total do servidor (EX-05), enviar e revisar', function () {
    $ator = R::usuario([Role::Attendant]);
    $os = Q::osEmDiagnostico();

    F::em(F::LOJA_A, function () use ($ator, $os): void {
        $this->actingAs($ator);
        $tela = Livewire::test(Editor::class, ['order' => $os])
            ->assertSee('Criar rascunho de orçamento')
            ->call('createDraft')
            ->call('addItem')->call('addItem')
            ->set('items.0.description', 'Troca de tela')->set('items.0.unitPrice', '400,00')
            ->set('items.1.kind', 'part')->set('items.1.description', 'Bateria')->set('items.1.unitPrice', '150,00')
            ->set('discountMode', 'percent')->set('discountValue', '10')
            ->assertSee('Total R$ 495,00');
        $tela->call('save')->assertHasNoErrors()->assertSee('Rascunho salvo.');
        $tela->call('send')->assertHasNoErrors()->assertSee('Orçamento enviado.')->assertSee('Versão 1 · Enviado')->assertDontSee('Enviar orçamento');
        $v1 = QuoteVersion::query()->where('service_order_id', $os->id)->firstOrFail();
        expect($v1->status)->toBe(QuoteStatus::Sent)->and($v1->total_amount->toDecimalString())->toBe('495.00');

        $tela->call('revise', $v1->id)->assertHasNoErrors()->assertSee('Versão 2 · Rascunho')->assertSee('Versão 1 · Substituído');
        expect(QuoteVersion::query()->where('service_order_id', $os->id)->count())->toBe(2);
    });
});

it('OS-D12: tela aberta antes de outra pessoa mudar a OS nao envia nem revisa (409), sem mudar a versao', function () {
    $ator = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($ator, $os);

    F::em(F::LOJA_A, function () use ($ator, $os, $v): void {
        $this->actingAs($ator);
        $tela = Livewire::test(Editor::class, ['order' => $os]);
        // Outra pessoa altera a OS depois que a tela abriu: o gatilho do banco sobe a versao.
        ServiceOrder::query()->whereKey($os->id)->update(['expected_at' => now()->addDays(3)->format('Y-m-d H:i:sP')]);

        $tela->call('send')->assertHasErrors(['quote'])->assertSee('alterada por outra pessoa');
        expect(QuoteVersion::query()->findOrFail($v->id)->status)->toBe(QuoteStatus::Draft);
    });

    $enviada = Q::enviar($ator, Q::recarregar($v));
    F::em(F::LOJA_A, function () use ($ator, $os, $enviada): void {
        $this->actingAs($ator);
        $tela = Livewire::test(Editor::class, ['order' => $os]);
        ServiceOrder::query()->whereKey($os->id)->update(['expected_at' => now()->addDays(4)->format('Y-m-d H:i:sP')]);

        $tela->call('revise', $enviada->id)->assertHasErrors(['quote']);
        expect(QuoteVersion::query()->findOrFail($enviada->id)->status)->toBe(QuoteStatus::Sent);
    });
});

it('rascunho salvo com desconto em percentual reabre em percentual e acompanha o subtotal', function () {
    $ator = X::admin();
    $os = Q::osEmDiagnostico();
    Q::rascunho($ator, $os, Q::dados(null, 'percent', '7,5'));

    F::em(F::LOJA_A, function () use ($ator, $os): void {
        $this->actingAs($ator);
        // 550,00 com 7,5% = 41,25 de desconto; total 508,75. Com mais 100,00 de item: 650,00 - 48,75 = 601,25.
        Livewire::test(Editor::class, ['order' => $os])
            ->assertSet('discountMode', 'percent')->assertSet('discountValue', '7,5')->assertSee('Total R$ 508,75')
            ->call('addItem')->set('items.2.description', 'Pelicula')->set('items.2.unitPrice', '100,00')
            ->assertSee('Total R$ 601,25');
    });
});

it('valor adulterado e ignorado: propriedade de total nao existe e o total gravado e recalculado dos itens', function () {
    $ator = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($ator, $os);

    F::em(F::LOJA_A, function () use ($ator, $os, $v): void {
        $this->actingAs($ator);
        $tela = Livewire::test(Editor::class, ['order' => $os]);
        expect(fn () => $tela->set('total', '0,01'))->toThrow(Exception::class, 'not found');
        expect(fn () => $tela->set('totalAmount', '0,01'))->toThrow(Exception::class, 'not found');
        $tela->call('save');
        expect(QuoteVersion::query()->findOrFail($v->id)->total_amount->toDecimalString())->toBe('550.00');
    });
});

it('subtotal e total adulterados na linha do banco sao descartados: o envio recalcula dos itens', function () {
    $ator = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($ator, $os);
    F::em(F::LOJA_A, fn () => DB::table('service_order_quote_versions')->where('id', $v->id)->update(['subtotal_amount' => 1, 'discount_amount' => 0, 'total_amount' => 1]));

    $enviada = Q::enviar($ator, $v);

    expect($enviada->subtotal_amount->toDecimalString())->toBe('550.00')->and($enviada->total_amount->toDecimalString())->toBe('550.00');
});

it('entrada invalida na tela mostra erro por campo e nao grava nada', function () {
    $ator = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($ator, $os);

    F::em(F::LOJA_A, function () use ($ator, $os, $v): void {
        $this->actingAs($ator);
        Livewire::test(Editor::class, ['order' => $os])
            ->set('items.0.quantity', '0')->set('items.1.unitPrice', 'abc')
            ->set('discountMode', 'fixed')->set('discountValue', '9999,00')
            ->call('save')
            ->assertHasErrors(['items.0.quantity', 'items.1.unitPrice']);
        expect(QuoteVersion::query()->findOrFail($v->id)->total_amount->toDecimalString())->toBe('550.00');
    });
});

it('desconto maior que o subtotal mostra erro e mantem o rascunho', function () {
    $ator = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($ator, $os);

    F::em(F::LOJA_A, function () use ($ator, $os, $v): void {
        $this->actingAs($ator);
        Livewire::test(Editor::class, ['order' => $os])
            ->set('discountMode', 'fixed')->set('discountValue', '600,00')
            ->call('save')->assertHasErrors(['discountValue']);
        expect(QuoteItem::query()->where('quote_version_id', $v->id)->count())->toBe(2);
    });
});
