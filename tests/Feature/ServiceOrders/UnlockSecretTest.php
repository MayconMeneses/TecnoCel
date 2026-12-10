<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Role;
use App\Domain\Retention\Actions\PurgeExpiredData;
use App\Domain\Retention\PhotoRetention;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\LockAccessStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\UnlockSecretVault;
use App\Livewire\ServiceOrders\Form;
use App\Livewire\ServiceOrders\UnlockSecretPanel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-70 (muda a D-06): a senha de desbloqueio informada pelo cliente fica numa tabela propria, so criptografada; so o
// tecnico da OS e o administrador veem, com registro na auditoria. Decisao do dono (2026-11-29): apagada no
// cancelamento; na OS entregue fica ate o fim da garantia e sai pela eliminacao automatica.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** Abre a OS pela tela, com o desbloqueio informado e a senha. */
function osComSenha(Customer $cliente, string $senha, string $status = 'informed_by_customer'): ServiceOrder
{
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($atd, $cliente, $senha, $status): void {
        test()->actingAs($atd);
        Livewire::test(Form::class, ['customer' => $cliente])->set('brand', 'Samsung')->set('model', 'Galaxy A15')
            ->set('reportedDefect', 'Tela piscando')->set('lockStatus', $status)->set('unlockCode', $senha)
            ->call('save')->assertHasNoErrors()->assertRedirect();
    });

    return F::em(F::LOJA_A, fn () => ServiceOrder::query()->where('customer_id', $cliente->id)->orderByDesc('id')->firstOrFail());
}

function cifraDa(ServiceOrder $os): ?string
{
    return F::em($os->store_id, fn () => DB::table('service_order_unlock_secrets')->where('service_order_id', $os->id)->value('ciphertext'));
}

it('o campo da senha fica sempre na tela (D-76); escrever marca o desbloqueio informado; a senha e guardada so criptografada', function () {
    $cliente = C::criar(F::LOJA_A);
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($cliente, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Form::class, ['customer' => $cliente])->assertSeeHtml('data-campo-desbloqueio')->assertSet('lockStatus', 'not_informed')
            ->set('unlockCode', '1-4-7-8-9')->assertSet('lockStatus', 'informed_by_customer')
            ->set('lockStatus', 'not_informed')->assertSet('unlockCode', '')->assertSeeHtml('data-campo-desbloqueio');
    });
    $os = osComSenha($cliente, '  4826 ');
    $cifra = cifraDa($os);

    expect($cifra)->toBeString()->not->toContain('4826')->and(decrypt($cifra, false))->toBe('4826');
});

it('senha escrita sem marcar a opcao vai para o cofre como informada; trocar para desbloqueado apaga; senha longa demais e recusada', function () {
    $semMarcar = osComSenha(C::criar(F::LOJA_A), 'abcd', 'not_informed');
    expect($semMarcar->lock_access_status)->toBe(LockAccessStatus::InformedByCustomer)
        ->and(decrypt((string) cifraDa($semMarcar), false))->toBe('abcd');

    $desbloqueado = C::criar(F::LOJA_A);
    $atd0 = S::atendente();
    F::em(F::LOJA_A, function () use ($desbloqueado, $atd0): void {
        test()->actingAs($atd0);
        Livewire::test(Form::class, ['customer' => $desbloqueado])->set('brand', 'Samsung')->set('model', 'Galaxy A15')->set('reportedDefect', 'Sem som')
            ->set('unlockCode', '1234')->set('lockStatus', 'unlocked_by_customer')->assertSet('unlockCode', '')
            ->call('save')->assertHasNoErrors()->assertRedirect();
    });
    $osDesbloqueada = F::em(F::LOJA_A, fn () => ServiceOrder::query()->where('customer_id', $desbloqueado->id)->firstOrFail());
    expect($osDesbloqueada->lock_access_status)->toBe(LockAccessStatus::UnlockedByCustomer)->and(cifraDa($osDesbloqueada))->toBeNull();

    $cliente = C::criar(F::LOJA_A);
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($cliente, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Form::class, ['customer' => $cliente])->set('brand', 'Samsung')->set('model', 'Galaxy A15')->set('reportedDefect', 'Sem som')
            ->set('lockStatus', 'informed_by_customer')->set('unlockCode', str_repeat('9', 61))->call('save')->assertHasErrors('unlockCode');
    });
});

it('so o tecnico da OS e o administrador veem; o atendente nao; cada visualizacao vai para a auditoria sem a senha', function () {
    $os = osComSenha(C::criar(F::LOJA_A), '0707');
    $tec = X::tecnico();
    S::atribuir($os, $tec);
    $admin = X::admin();
    $outroTec = X::tecnico();

    foreach ([$tec, $admin] as $quem) {
        F::em(F::LOJA_A, function () use ($quem, $os): void {
            $this->actingAs($quem);
            Livewire::test(UnlockSecretPanel::class, ['orderId' => $os->id])->assertSee('Ver senha')->assertDontSee('0707')
                ->call('reveal')->assertSee('0707');
        });
    }
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($os, $atd): void {
        $this->actingAs($atd);
        Livewire::test(UnlockSecretPanel::class, ['orderId' => $os->id])->assertDontSee('Ver senha')->call('reveal')->assertForbidden();
    });
    F::em(F::LOJA_A, function () use ($outroTec, $os): void {
        $this->actingAs($outroTec);
        Livewire::test(UnlockSecretPanel::class, ['orderId' => $os->id])->assertStatus(404);   // OS de outro tecnico: fora da visao
    });
    $eventos = F::em(F::LOJA_A, fn () => DB::table('security_events')->where('type', 'unlock_secret_viewed')->where('context->service_order_id', $os->id)->get());

    expect($eventos)->toHaveCount(2)->and($eventos->pluck('context')->implode(' '))->not->toContain('0707')
        ->and($eventos->pluck('user_id')->sort()->values()->all())->toBe(collect([$tec->id, $admin->id])->sort()->values()->all());
});

it('a senha e apagada no cancelamento; na entrega fica ate o fim da garantia e depois sai pela eliminacao automatica', function () {
    $cancelada = osComSenha(C::criar(F::LOJA_A), '1111');
    expect(cifraDa($cancelada))->not->toBeNull();
    X::agir(X::admin(), X::recarregar($cancelada), T::Cancel, 'Cliente desistiu');
    expect(cifraDa($cancelada))->toBeNull();

    $admin = X::admin();
    $os = M::aprovada($admin);
    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['lock_access_status' => 'informed_by_customer']));
    $comInformado = X::recarregar($os);
    F::em(F::LOJA_A, fn () => app(UnlockSecretVault::class)->store($admin, $comInformado, '2222'));
    expect(cifraDa($os))->not->toBeNull();
    $pronta = X::agir($admin, X::recarregar($os), T::CompleteService);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $pronta->id, 'Maria da Silva', $pronta->version));

    $entregue = X::recarregar($os);
    $fim = F::em(F::LOJA_A, fn () => PhotoRetention::keepUntil($entregue));
    expect(cifraDa($os))->not->toBeNull()->and($fim)->not->toBeNull()
        ->and(F::em(F::LOJA_A, fn () => app(UnlockSecretVault::class)->reveal($admin, $entregue)))->toBe('2222');

    app(PurgeExpiredData::class)->handle(F::LOJA_A, $fim->subDay());
    expect(cifraDa($os))->not->toBeNull();
    $contagem = app(PurgeExpiredData::class)->handle(F::LOJA_A, $fim->addDay());
    expect(cifraDa($os))->toBeNull()->and($contagem['unlocks'])->toBeGreaterThanOrEqual(1);
});

it('a tabela da senha nao aceita alteracao pela aplicacao e a outra loja nao le', function () {
    $os = osComSenha(C::criar(F::LOJA_A), '3333');

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_unlock_secrets')->where('service_order_id', $os->id)->update(['ciphertext' => str_repeat('x', 50)])))
        ->toThrow(QueryException::class)
        ->and(F::em(F::LOJA_B, fn () => DB::table('service_order_unlock_secrets')->where('service_order_id', $os->id)->count()))->toBe(0);
});

it('o papel atendente com papel tecnico junto ve so se for o tecnico atribuido', function () {
    $os = osComSenha(C::criar(F::LOJA_A), '4444');
    $misto = R::usuario([Role::Attendant, Role::Technician], F::LOJA_A, mfa: false);

    F::em(F::LOJA_A, function () use ($misto, $os): void {
        $this->actingAs($misto);
        Livewire::test(UnlockSecretPanel::class, ['orderId' => $os->id])->assertDontSee('Ver senha');
    });
});
