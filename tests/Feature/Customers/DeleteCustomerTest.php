<?php

use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Customers\Actions\DeleteCustomer;
use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\Customers\Actions\UpdateCustomer;
use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Customers\Delete;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-54: excluir cliente. Sem historico, apaga de vez; com OS, anonimiza ("Cliente removido") e as OS ficam. So
// administrador, com senha recente e motivo; fica na auditoria so com o motivo.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('cliente sem OS e apagado de vez; a auditoria guarda o motivo e nao guarda o nome', function () {
    $admin = X::admin();
    $nome = 'Sem Historico '.bin2hex(random_bytes(3));
    $c = C::criar(F::LOJA_A, $nome);

    expect(F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $c->id, 'Pediu a exclusão')))->toBe('deleted')
        ->and(F::em(F::LOJA_A, fn () => Customer::query()->whereKey($c->id)->exists()))->toBeFalse();
    $a = F::em(F::LOJA_A, fn () => AuditEntry::query()->where('action', 'customer_deleted')->where('subject_id', $c->id)->first());
    expect($a?->user_id)->toBe($admin->id)->and($a?->changes['reason']['para'] ?? null)->toBe('Pediu a exclusão')
        ->and(json_encode($a?->changes))->not->toContain('Sem Historico');
});

it('cliente com OS e anonimizado; a OS continua; some da busca e nao pode ser editado nem receber OS nova', function () {
    $admin = X::admin();
    $os = X::agir($admin, S::criar(F::LOJA_A, [], null, $admin), T::Cancel, 'Cliente desistiu');
    $c = F::em(F::LOJA_A, fn () => Customer::query()->findOrFail($os->customer_id));

    expect(F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $c->id, 'Pediu a exclusão')))->toBe('anonymized');
    $depois = F::em(F::LOJA_A, fn () => Customer::query()->findOrFail($c->id));
    expect($depois->name)->toBe('Cliente removido')->and($depois->phone_digits)->toBe('0000000000')->and($depois->whatsapp_phone)->toBeNull()
        ->and($depois->notes)->toBeNull()->and($depois->anonymized_at)->not->toBeNull()
        ->and(F::em(F::LOJA_A, fn () => ServiceOrder::query()->whereKey($os->id)->value('customer_id')))->toBe($c->id)
        ->and(F::em(F::LOJA_A, fn () => collect(app(SearchCustomers::class)->handle($admin, 'Cliente removido', 200)->items())->pluck('id')))->not->toContain($c->id)
        ->and(F::em(F::LOJA_A, fn () => AuditEntry::query()->where('action', 'customer_anonymized')->where('subject_id', $c->id)->exists()))->toBeTrue();
    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateCustomer::class)->handle($admin, $c->id, CustomerData::make('Volta', '(85) 99999-1111', '', ''))))->toThrow(ValidationException::class, 'excluído')
        ->and(fn () => F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $c->id, 'De novo')))->toThrow(ValidationException::class, 'já foi excluído');
});

it('OS em andamento ou entregue com saldo barra a exclusao; quitada, o cliente pode ser excluido', function () {
    $admin = X::admin();
    $excluir = fn (ServiceOrder $os) => F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $os->customer_id, 'Pediu a exclusão'));
    $nome = fn (ServiceOrder $os) => F::em(F::LOJA_A, fn () => Customer::query()->whereKey($os->customer_id)->value('anonymized_at'));

    $aberta = S::criar(F::LOJA_A, [], null, $admin);
    expect(fn () => $excluir($aberta))->toThrow(ValidationException::class, 'OS em andamento')->and($nome($aberta))->toBeNull();

    $devendo = M::entregue($admin);
    expect(fn () => $excluir($devendo))->toThrow(ValidationException::class, 'saldo a receber')->and($nome($devendo))->toBeNull();

    M::pagar($admin, $devendo, '550,00');
    expect($excluir($devendo))->toBe('anonymized');
});

it('so administrador, com senha recente e motivo', function () {
    $atd = S::atendente();
    $admin = X::admin();
    $c = C::criar(F::LOJA_A);

    expect(fn () => F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($atd, $c->id, 'Motivo')))->toThrow(AuthorizationException::class)
        ->and(fn () => F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $c->id, '')))->toThrow(ValidationException::class, 'motivo');
    R::senhaVencida();
    expect(fn () => F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $c->id, 'Motivo')))->toThrow(RecentPasswordRequiredException::class)
        ->and(F::em(F::LOJA_A, fn () => Customer::query()->whereKey($c->id)->value('anonymized_at')))->toBeNull();
});

it('tela: o administrador ve "Excluir cliente"; o atendente nao; excluir leva a lista com o aviso', function () {
    $admin = X::admin();
    $atd = S::atendente();
    $c = C::criar(F::LOJA_A);

    C::como($admin);
    $this->get(route('clientes.show', ['customer' => $c->public_id]))->assertOk()->assertSee('Excluir cliente');
    C::como($atd);
    $this->get(route('clientes.show', ['customer' => $c->public_id]))->assertOk()->assertDontSee('Excluir cliente');

    F::em(F::LOJA_A, function () use ($admin, $c): void {
        $this->actingAs($admin);
        Livewire::test(Delete::class, ['customerId' => $c->id, 'customerPublicId' => $c->public_id])
            ->set('deleteReason', 'Pediu a exclusão')->call('delete')->assertRedirect(route('clientes.index'));
    });
});
