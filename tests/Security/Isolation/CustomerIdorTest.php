<?php

use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\Customers\Actions\UpdateCustomer;
use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Role;
use App\Livewire\Customers\Form;
use App\Livewire\Customers\Index;
use App\Livewire\Customers\Show;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// SEC-005, RLS-10 (parte clientes): ID de outra loja responde 404 por HTTP e por Livewire.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('HTTP: cliente de outra loja responde 404 em ver e editar; o da propria loja responde 200', function () {
    $atendenteA = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $deB = C::criar(F::LOJA_B, 'Cliente da Loja B');
    $deA = C::criar(F::LOJA_A);

    C::como($atendenteA);
    $this->get('/clientes/'.$deB->public_id)->assertNotFound();
    $this->get('/clientes/'.$deB->public_id.'/editar')->assertNotFound();
    $this->get('/clientes/'.$deA->public_id)->assertOk();
    // O sequencial nao e aceito como identificador na URL.
    $this->get('/clientes/'.$deB->id)->assertNotFound();
});

it('HTTP: a lista da loja A nao mostra clientes da loja B', function () {
    $atendenteA = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    C::criar(F::LOJA_B, 'Nome Exclusivo da Loja B');

    C::como($atendenteA);
    $this->get('/clientes')->assertOk()->assertDontSee('Nome Exclusivo da Loja B');
});

it('Livewire: montar Show ou Form com cliente de outra loja falha com 404 (ModelNotFound)', function () {
    $atendenteA = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $deB = C::criar(F::LOJA_B);

    F::em(F::LOJA_A, function () use ($atendenteA, $deB): void {
        $this->actingAs($atendenteA);
        Livewire::test(Show::class, ['customer' => $deB])->assertNotFound();
        Livewire::test(Form::class, ['customer' => $deB])->assertNotFound();
    });
});

it('Livewire: o ID do cliente e travado e nao pode ser adulterado pelo navegador', function () {
    $atendenteA = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $deA = C::criar(F::LOJA_A);
    $deB = C::criar(F::LOJA_B, 'Nao Pode Mudar');

    F::em(F::LOJA_A, function () use ($atendenteA, $deA, $deB): void {
        $this->actingAs($atendenteA);
        $form = Livewire::test(Form::class, ['customer' => $deA]);
        expect(fn () => $form->set('customerId', $deB->id))->toThrow(CannotUpdateLockedPropertyException::class);
        expect(fn () => Livewire::test(Show::class, ['customer' => $deA])->set('customerId', $deB->id))->toThrow(CannotUpdateLockedPropertyException::class);
    });
    $nome = F::em(F::LOJA_B, fn () => Customer::query()->findOrFail($deB->id)->name);
    expect($nome)->toBe('Nao Pode Mudar');
});

it('Action: editar por ID de outra loja falha e nao altera o cliente', function () {
    $atendenteA = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $deB = C::criar(F::LOJA_B, 'Intocavel');
    $dados = CustomerData::make('Invadido', '85999990000', '', '');

    F::em(F::LOJA_A, function () use ($atendenteA, $deB, $dados): void {
        expect(fn () => app(UpdateCustomer::class)->handle($atendenteA, $deB->id, $dados))->toThrow(ModelNotFoundException::class);
    });
    expect(F::em(F::LOJA_B, fn () => Customer::query()->findOrFail($deB->id)->name))->toBe('Intocavel');
});

it('banco: o cliente nao e gravado em outra loja nem com store_id adulterado, e a busca nao cruza lojas', function () {
    $deB = C::criar(F::LOJA_B, 'Somente B');
    $atendenteA = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);

    F::em(F::LOJA_A, function () use ($deB, $atendenteA): void {
        expect(DB::table('customers')->where('id', $deB->id)->exists())->toBeFalse();
        expect(app(SearchCustomers::class)->handle($atendenteA, 'Somente B')->count())->toBe(0);
        expect(fn () => DB::table('customers')->insert(['store_id' => F::LOJA_B, 'name' => 'Cruzado', 'phone' => '1', 'phone_digits' => '5585999990000']))
            ->toThrow(QueryException::class);
    });
});

it('Index: usuario sem permissao nao lista clientes', function () {
    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false);

    F::em(F::LOJA_A, function () use ($tecnico): void {
        $this->actingAs($tecnico);
        Livewire::test(Index::class)->assertForbidden();
    });
});
