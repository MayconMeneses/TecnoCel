<?php

use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Customers\Actions\DeleteCustomer;
use App\Domain\Customers\Actions\UpdateCustomer;
use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Livewire\Credit\Index as Fiado;
use App\Livewire\Customers\Form;
use App\Livewire\Customers\Show;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-73: endereco opcional do cliente. Cadastro e edicao pela tela, validacao, ficha, aba Fiado, auditoria so pelo nome
// do campo e apagado na exclusao do cliente.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('cadastra com endereco (espacos normalizados), mostra na ficha e edita para vazio', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    F::em(F::LOJA_A, function () use ($atendente): void {
        $this->actingAs($atendente);
        $nome = 'Endereco Cliente '.bin2hex(random_bytes(2));
        Livewire::test(Form::class)->assertSeeHtml('id="address"')->set('name', $nome)->set('phone', '(85) 99999-4321')
            ->set('address', '  Rua das Flores,   120 - Centro  ')->call('save')->assertHasNoErrors();
        $c = Customer::query()->where('name', $nome)->firstOrFail();
        expect($c->address)->toBe('Rua das Flores, 120 - Centro');
        Livewire::test(Show::class, ['customer' => $c])->assertSee('Endereço: Rua das Flores, 120 - Centro');

        Livewire::test(Form::class, ['customer' => $c])->assertSet('address', 'Rua das Flores, 120 - Centro')
            ->set('address', '   ')->call('save')->assertHasNoErrors();
        expect($c->fresh()->address)->toBeNull();
        Livewire::test(Show::class, ['customer' => $c->fresh()])->assertSee('Endereço: não informado');
    });
});

it('endereco curto demais ou longo demais e recusado sem salvar', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    F::em(F::LOJA_A, function () use ($atendente): void {
        $this->actingAs($atendente);
        $antes = Customer::query()->count();
        Livewire::test(Form::class)->set('name', 'Teste Curto')->set('phone', '(85) 99999-4322')->set('address', 'Ru')
            ->call('save')->assertHasErrors('address');
        Livewire::test(Form::class)->set('name', 'Teste Longo')->set('phone', '(85) 99999-4323')->set('address', str_repeat('a', 301))
            ->call('save')->assertHasErrors('address');
        expect(Customer::query()->count())->toBe($antes);
    });
});

it('a auditoria registra que o endereco mudou, sem guardar o endereco', function () {
    $admin = X::admin();
    $c = C::criar(F::LOJA_A);
    F::em(F::LOJA_A, fn () => app(UpdateCustomer::class)->handle($admin, $c->id, CustomerData::make($c->name, $c->phone, '', '', 'Travessa Secreta, 77')));
    $a = F::em(F::LOJA_A, fn () => AuditEntry::query()->where('action', 'customer_updated')->where('subject_id', $c->id)->orderByDesc('id')->first());

    expect($a)->not->toBeNull()->and(json_encode($a->changes, JSON_UNESCAPED_UNICODE))->toContain('address')->not->toContain('Travessa Secreta');
});

it('excluir cliente com historico apaga o endereco', function () {
    $admin = X::admin();
    $os = X::agir($admin, S::criar(F::LOJA_A, [], null, $admin), T::Cancel, 'Cliente desistiu');
    $c = F::em(F::LOJA_A, fn () => Customer::query()->findOrFail($os->customer_id));
    F::em(F::LOJA_A, fn () => app(UpdateCustomer::class)->handle($admin, $c->id, CustomerData::make($c->name, $c->phone, '', '', 'Rua Apagar, 1')));

    expect(F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $c->id, 'Pediu a exclusão')))->toBe('anonymized')
        ->and(F::em(F::LOJA_A, fn () => Customer::query()->whereKey($c->id)->value('address')))->toBeNull();
});

it('aba Fiado mostra o endereco do cliente que deve; sem endereco, nao mostra a linha', function () {
    $atd = S::atendente();
    $comEndereco = C::criar(F::LOJA_A, 'Fiado Endereco '.bin2hex(random_bytes(2)));
    $semEndereco = C::criar(F::LOJA_A, 'Fiado Sem Endereco '.bin2hex(random_bytes(2)));
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(UpdateCustomer::class)->handle($admin, $comEndereco->id, CustomerData::make($comEndereco->name, $comEndereco->phone, '', '', 'Rua do Fiado, 45 - Aldeota')));
    foreach ([$comEndereco, $semEndereco] as $cli) {
        F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Cabo', '1', '30,00', '', 'pix',
            customer: $cli->public_id, pagamento: new PaymentChoice(credit: true, paidNow: '0,00')));
    }
    F::em(F::LOJA_A, function () use ($atd, $comEndereco, $semEndereco): void {
        $this->actingAs($atd);
        Livewire::test(Fiado::class)->set('search', $comEndereco->name)->assertSee('Endereço: Rua do Fiado, 45 - Aldeota');
        Livewire::test(Fiado::class)->set('search', $semEndereco->name)->assertSee($semEndereco->name)->assertDontSeeHtml('data-fiado-endereco');
    });
});
