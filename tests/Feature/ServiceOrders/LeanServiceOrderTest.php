<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Actions\ListAssignableTechnicians;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Quotes\Decision;
use App\Livewire\Quotes\Editor;
use App\Livewire\ServiceOrders\ChooseCustomer;
use App\Livewire\ServiceOrders\Execution;
use App\Livewire\ServiceOrders\Form;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-105: OS com menos campos a vista e menos passos, sem mudar as regras.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('cliente novo na abertura: leva o que foi pesquisado, valida, avisa repetido e segue para o aparelho', function () {
    $admin = X::admin();

    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        $nome = 'Joana '.bin2hex(random_bytes(4));
        $numero = '(85) 98'.random_int(100, 999).'-'.random_int(1000, 9999);
        Livewire::test(ChooseCustomer::class)->set('search', $nome)->call('startCustomer')
            ->assertSet('name', $nome)->assertSet('phone', '')
            ->call('createCustomer')->assertHasErrors(['phone']);
        expect(Customer::query()->where('name', $nome)->exists())->toBeFalse();

        $tela = Livewire::test(ChooseCustomer::class)->set('search', $numero)->call('startCustomer')
            ->assertSet('name', '')->assertSet('phone', $numero)
            ->set('name', $nome)->call('createCustomer')->assertHasNoErrors();
        $c = Customer::query()->where('name', $nome)->sole();
        $tela->assertRedirect(route('ordens.abrir', ['customer' => $c->public_id]));

        Livewire::test(ChooseCustomer::class)->call('startCustomer')->set('phone', $numero)->assertSee('Já existe cadastro com este telefone');
    });
});

it('marca e modelo so aparecem ao pedir, quando o aparelho nao esta na lista ou com erro', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        $cliente = ServiceOrder::query()->findOrFail($os->id)->customer;
        $tela = fn () => Livewire::test(Form::class, ['customer' => $cliente]);
        $tela()->assertDontSeeHtml('id="brand"')->call('typeDevice')->assertSeeHtml('id="brand"');
        $tela()->set('deviceSearch', 'zzqq marca que nao existe')->assertSeeHtml('id="brand"');
        $tela()->set('reportedDefect', 'Nao liga')->call('save')->assertHasErrors(['brand'])->assertSeeHtml('id="brand"');
        $tela()->set('deviceSearch', 'galaxy a15')->call('pickDevice', Form::deviceKey('Samsung', 'Galaxy A15'))
            ->assertSet('brand', 'Samsung')->assertSeeHtml('data-aparelho-escolhido')->assertDontSeeHtml('id="brand"');
    });
});

it('tecnico unico ja vem escolhido no orcamento da abertura; com dois, a escolha fica em branco', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        $cliente = ServiceOrder::query()->findOrFail($os->id)->customer;
        // A loja de teste tem mais de um tecnico: nada e escolhido sozinho.
        Livewire::test(Form::class, ['customer' => $cliente])->set('quote.enabled', true)->assertSet('quote.technicianId', '');
        $this->mock(ListAssignableTechnicians::class)->shouldReceive('handle')->andReturn(new Collection([$admin]));
        Livewire::test(Form::class, ['customer' => $cliente])->set('quote.enabled', true)->assertSet('quote.technicianId', (string) $admin->id);
    });
});

it('critico: abrir a tela do orcamento nao grava nada; erro ao enviar nao deixa rascunho; enviar grava tudo de uma vez', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        ServiceOrder::query()->whereKey($os->id)->update(['planned_service' => "Trocar a tela\n e limpar"]);
        $total = fn (): int => QuoteVersion::query()->where('service_order_id', $os->id)->count();
        $tela = Livewire::test(Editor::class, ['order' => ServiceOrder::query()->findOrFail($os->id)])
            ->assertSee('Novo orçamento')->assertSet('items.0.description', 'Trocar a tela e limpar')->assertSet('draftId', null);
        expect($total())->toBe(0);

        $tela->call('send')->assertHasErrors(['items.0.unitPrice']);
        expect($total())->toBe(0);

        $tela->set('items.0.unitPrice', '300,00')->call('send')->assertHasNoErrors()->assertSee('Versão 1 · Enviado');
        expect($total())->toBe(1);
    });
});

it('critico: outra pessoa mudou a OS com a tela aberta: enviar direto nao deixa rascunho para tras', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Editor::class, ['order' => ServiceOrder::query()->findOrFail($os->id)])
            ->set('items.0.description', 'Troca de tela')->set('items.0.unitPrice', '300,00');
        ServiceOrder::query()->whereKey($os->id)->update(['expected_at' => now()->addDays(3)->format('Y-m-d H:i:sP')]);
        $tela->call('send')->assertHasErrors(['quote']);
        expect(QuoteVersion::query()->where('service_order_id', $os->id)->count())->toBe(0);
    });
});

it('aprovacao: cliente e peca disponivel ja preenchidos; o canal continua obrigatorio', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico(F::LOJA_A);
    $v = Q::enviar($admin, Q::rascunho($admin, $os));

    F::em(F::LOJA_A, function () use ($admin, $os, $v): void {
        $this->actingAs($admin);
        $cliente = ServiceOrder::query()->findOrFail($os->id)->customer->name;
        Livewire::test(Decision::class, ['orderId' => $os->id, 'versionId' => $v->id])
            ->assertSet('approvedByName', $cliente)->assertSet('part', 'available')->assertSet('channel', '')
            ->call('approve')->assertHasErrors(['channel']);
    });
});

it('motivo do andamento so aparece na acao que exige, e continua obrigatorio no servidor', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Execution::class, ['orderId' => $os->id])->assertDontSeeHtml('execution-reason')
            ->call('choose', 'cancelar')->assertSeeHtml('execution-reason')->assertSee('Confirmar: Cancelar')
            ->call('run', 'cancelar')->assertHasErrors(['reason'])->assertSeeHtml('execution-reason')
            ->set('reason', 'Cliente desistiu')->call('run', 'cancelar')->assertHasNoErrors();
    });
    expect(X::recarregar($os)->status)->toBe(St::Cancelled);
});
