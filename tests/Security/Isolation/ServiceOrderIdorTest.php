<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Actions\OpenServiceOrder;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\ServiceOrders\Form;
use App\Livewire\ServiceOrders\Show;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// SEC-005, DB-005, RLS-10 (parte OS): ID de outra loja responde 404 por HTTP e por Livewire; IDs travados.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('HTTP: OS de outra loja responde 404; a da propria loja, 200; o sequencial nao e aceito', function () {
    $ator = S::atendente();
    $deB = S::criar(F::LOJA_B, ['brand' => 'MarcaExclusivaB']);
    $deA = S::criar(F::LOJA_A, [], null, $ator);

    C::como($ator);
    $this->get('/ordens/'.$deB->public_id)->assertNotFound();
    $this->get('/ordens/'.$deA->public_id)->assertOk();
    $this->get('/ordens/'.$deB->id)->assertNotFound();
    $this->get('/ordens/'.$deA->id)->assertNotFound();
});

it('HTTP: abrir OS para cliente de outra loja responde 404', function () {
    $ator = S::atendente();
    $clienteB = C::criar(F::LOJA_B);

    C::como($ator);
    $this->get('/clientes/'.$clienteB->public_id.'/ordens/nova')->assertNotFound();
});

it('HTTP: a lista e o historico do cliente da loja A nao mostram OS da loja B', function () {
    $ator = S::atendente();
    // Nome so com letras: a busca nao o trata como numero (protocolo/IMEI) e o controle na loja B e deterministico.
    $nome = 'Exclusivo'.strtr(bin2hex(random_bytes(4)), '0123456789', 'ghijklmnop');
    $clienteB = C::criar(F::LOJA_B, $nome);
    $osB = S::criar(F::LOJA_B, [], $clienteB);

    C::como($ator);
    $this->get('/ordens')->assertOk()->assertDontSee($nome);
    $busca = app(SearchServiceOrders::class);
    // Controle: a loja B encontra a propria OS; a loja A nao encontra nada pelo mesmo termo.
    expect(F::em(F::LOJA_B, fn () => $busca->handle($ator, $nome)->count()))->toBe(1)
        ->and(F::em(F::LOJA_A, fn () => $busca->handle($ator, $nome)->count()))->toBe(0);
    // Busca por numero (protocolo da OS da loja B): tudo que a loja A recebe pertence a loja A.
    $lojas = F::em(F::LOJA_A, fn () => $busca->handle($ator, (string) $osB->number, null, null, 100)->getCollection()->pluck('store_id')->unique()->values()->all());
    expect($lojas === [] || $lojas === [F::LOJA_A])->toBeTrue();
});
it('Livewire: montar Show com OS de outra loja e Form com cliente de outra loja falha com 404', function () {
    $ator = S::atendente();
    $osB = S::criar(F::LOJA_B);
    $clienteB = C::criar(F::LOJA_B);

    F::em(F::LOJA_A, function () use ($ator, $osB, $clienteB): void {
        $this->actingAs($ator);
        Livewire::test(Show::class, ['order' => $osB])->assertNotFound();
        Livewire::test(Form::class, ['customer' => $clienteB])->assertNotFound();
    });
});

it('Livewire: orderId, customerId e creationKey sao travados contra adulteracao pelo navegador', function () {
    $ator = S::atendente();
    $osA = S::criar(F::LOJA_A, [], null, $ator);
    $osB = S::criar(F::LOJA_B);
    $clienteA = C::criar(F::LOJA_A);
    $clienteB = C::criar(F::LOJA_B);

    F::em(F::LOJA_A, function () use ($ator, $osA, $osB, $clienteA, $clienteB): void {
        $this->actingAs($ator);
        expect(fn () => Livewire::test(Show::class, ['order' => $osA])->set('orderId', $osB->id))->toThrow(CannotUpdateLockedPropertyException::class);
        $form = Livewire::test(Form::class, ['customer' => $clienteA]);
        expect(fn () => $form->set('customerId', $clienteB->id))->toThrow(CannotUpdateLockedPropertyException::class);
        expect(fn () => $form->set('creationKey', 'chave-adulterada-0000'))->toThrow(CannotUpdateLockedPropertyException::class);
    });
});

it('Action: abrir OS com cliente de outra loja falha e nao grava nada em loja alguma', function () {
    $ator = S::atendente();
    $clienteB = C::criar(F::LOJA_B);
    $contar = fn (int $loja) => F::em($loja, fn () => (int) DB::table('service_orders')->count());
    [$a, $b] = [$contar(F::LOJA_A), $contar(F::LOJA_B)];

    F::em(F::LOJA_A, function () use ($ator, $clienteB): void {
        expect(fn () => app(OpenServiceOrder::class)->handle($ator, $clienteB->id, S::dados(), bin2hex(random_bytes(16))))->toThrow(ModelNotFoundException::class);
    });

    expect($contar(F::LOJA_A))->toBe($a)->and($contar(F::LOJA_B))->toBe($b);
});

it('busca: o tecnico de outra loja atribuido a OS nao enxerga a OS (loja vence atribuicao)', function () {
    $tecnicoB = R::usuario([Role::Technician], F::LOJA_B, mfa: false);
    $osA = S::criar(F::LOJA_A);

    F::em(F::LOJA_B, function () use ($tecnicoB, $osA): void {
        expect(ServiceOrder::query()->whereKey($osA->id)->exists())->toBeFalse()
            ->and(app(SearchServiceOrders::class)->handle($tecnicoB)->count())->toBe(0);
    });
});
