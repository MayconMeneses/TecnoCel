<?php

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\ServiceOrders\Delivery;
use App\Livewire\ServiceOrders\Show;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 2.8, criterio 10 (OS-006, OS-010, OS-011, D-17): entrega com quem retirou, funcionario, data e hora e valor
// cobrado fixado no servidor; saldo pendente permitido; OS entregue congelada no banco.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** OS consertada e pronta para retirada, com orcamento de 550,00 aprovado de verdade (versao, itens, decisao). */
function osProntaComOrcamento(User $admin, int $loja = F::LOJA_A): ServiceOrder
{
    $os = Q::osEmDiagnostico($loja);
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $versao = Q::versaoDaOs($v);
    F::em($loja, fn () => app(ApproveQuote::class)->handle($admin, $v->id, QuoteDecisionChannel::InPerson, 'Maria da Silva', ApprovalPart::Available, $versao));

    return X::agir($admin, X::recarregar($os), T::CompleteService);
}

function entregarComo(User $ator, ServiceOrder $os, string $nome = 'Maria da Silva', ?string $chave = null, ?int $versao = null): ServiceOrder
{
    $versao ??= X::recarregar($os)->version;

    return F::em($os->store_id, fn () => app(DeliverServiceOrder::class)->handle($ator, $os->id, $nome, $versao, $chave));
}

it('criterio 10: atendente entrega; grava quem retirou, funcionario, data e hora e fixa o valor aprovado', function () {
    $admin = X::admin();
    $atd = S::atendente();
    $os = osProntaComOrcamento($admin);

    $entregue = entregarComo($atd, $os, '  João Retirante  ');

    expect($entregue->status)->toBe(St::Delivered)
        ->and($entregue->delivered_to_name)->toBe('João Retirante')
        ->and($entregue->delivered_by_user_id)->toBe($atd->id)
        ->and($entregue->delivered_at)->not->toBeNull()
        ->and($entregue->charged_base_amount)->toBe('550.00');
    $evento = collect(X::eventos($os))->last();
    expect($evento->action)->toBe('registrar_entrega')->and($evento->actor_user_id)->toBe($atd->id)->and($evento->type)->toBe('delivered');
});

it('OS devolvida sem conserto (recusa) e entregue com valor cobrado zero', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(RefuseQuote::class)->handle($admin, $v->id, $versao));

    expect(entregarComo($admin, $os)->charged_base_amount)->toBe('0.00');
});

it('OS consertada sem orcamento aprovado nao e entregue (sem valor a fixar)', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'pronto_consertado');

    expect(fn () => entregarComo($admin, $os))->toThrow(ValidationException::class, 'orçamento aprovado');
    expect(X::recarregar($os)->status)->toBe(St::ReadyForPickup);
});

it('tecnico nao registra entrega (403) e nome de quem retirou e obrigatorio', function () {
    $admin = X::admin();
    $os = osProntaComOrcamento($admin);
    $tecId = X::recarregar($os)->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));

    expect(fn () => entregarComo($tec, $os))->toThrow(AuthorizationException::class)
        ->and(fn () => entregarComo($admin, $os, '   '))->toThrow(ValidationException::class);
    expect(X::recarregar($os)->status)->toBe(St::ReadyForPickup);
});

it('duplo clique: a mesma chave devolve a entrega ja feita, sem segundo evento; versao velha recebe 409', function () {
    $admin = X::admin();
    $os = osProntaComOrcamento($admin);
    $antes = X::recarregar($os)->version;
    $chave = bin2hex(random_bytes(16));

    entregarComo($admin, $os, chave: $chave, versao: $antes);
    $repetida = entregarComo($admin, $os, chave: $chave, versao: $antes);

    expect($repetida->status)->toBe(St::Delivered)
        ->and(collect(X::eventos($os))->where('action', 'registrar_entrega')->count())->toBe(1);
    $outra = osProntaComOrcamento($admin);
    $velha = X::recarregar($outra)->version - 1;
    expect(fn () => entregarComo($admin, $outra, versao: $velha))->toThrow(StaleServiceOrderException::class);
});

it('OS-011: OS entregue nao muda no banco, nem status nem valor nem quem retirou', function () {
    $admin = X::admin();
    $os = osProntaComOrcamento($admin);
    entregarComo($admin, $os);

    foreach (['charged_base_amount = 1.00', "delivered_to_name = 'Outro'", "status = 'em_conserto', outcome = null, delivered_at = null, delivered_to_name = null, delivered_by_user_id = null, charged_base_amount = null"] as $set) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_orders set $set where id = {$os->id}")))->toThrow(QueryException::class, 'entregue congelada');
    }
    expect(X::recarregar($os)->charged_base_amount)->toBe('550.00');
});

it('OS ainda nao entregue continua editavel (o gatilho so congela a entregue)', function () {
    $os = osProntaComOrcamento(X::admin());

    expect(F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['expected_at' => now()->addDay()->format('Y-m-d H:i:sP')])))->toBe(1);
});

it('tela: mostra o valor do servidor, nao aceita valor do navegador, registra e mostra os dados da entrega', function () {
    $admin = X::admin();
    $atd = S::atendente();
    $os = osProntaComOrcamento($admin);

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        $tela = Livewire::test(Delivery::class, ['orderId' => $os->id])->assertSee('Valor cobrado')->assertSee('R$ 550,00')->assertSee('saldo pendente');
        expect(fn () => $tela->set('chargedBaseAmount', '0,01'))->toThrow(Exception::class, 'not found');
        $tela->set('receive', 'later')->set('deliveredToName', '')->call('deliver')->assertHasErrors(['deliveredToName']);
        $tela->set('deliveredToName', 'Maria da Silva')->call('deliver')->assertHasNoErrors()->assertRedirect(route('ordens.show', ['order' => $os->public_id]));
    });
    expect(X::recarregar($os)->charged_base_amount)->toBe('550.00');

    $entregue = X::recarregar($os);
    F::em(F::LOJA_A, function () use ($atd, $os, $entregue): void {
        $this->actingAs($atd);
        Livewire::test(Delivery::class, ['orderId' => $os->id])
            ->assertSee('Retirado por: Maria da Silva')->assertSee('Entregue por: '.$atd->name)->assertSee('R$ 550,00')->assertDontSee('Registrar entrega');
        Livewire::test(Show::class, ['order' => $entregue])->assertSeeHtml('data-delivery');
    });
});

it('tela: tecnico nao ve o formulario; OS de outra loja responde 404', function () {
    $admin = X::admin();
    $os = osProntaComOrcamento($admin);
    $tecId = X::recarregar($os)->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));
    $osB = osProntaComOrcamento(X::admin(F::LOJA_B), F::LOJA_B);

    F::em(F::LOJA_A, function () use ($tec, $admin, $os, $osB): void {
        $this->actingAs($tec);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->assertDontSee('Registrar entrega');
        $this->actingAs($admin);
        Livewire::test(Delivery::class, ['orderId' => $osB->id])->assertStatus(404);
    });
});

it('G2-10: o tecnico atribuido ve a OS pronta e a entregue sem nenhum valor; o administrador ve o valor cobrado', function () {
    $admin = X::admin();
    $os = osProntaComOrcamento($admin);
    $tecId = X::recarregar($os)->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));
    $url = '/ordens/'.$os->public_id;
    $semValor = fn (string $html) => expect($html)->not->toContain('R$')->not->toContain('550,00')->not->toContain('550.00')->not->toContain('Valor cobrado');

    C::como($tec);
    $semValor($this->get($url)->assertOk()->getContent());

    entregarComo($admin, $os);
    C::como($tec);
    $html = $this->get($url)->assertOk()->getContent();
    $semValor($html);
    expect($html)->toContain('Retirado por: Maria da Silva');

    C::como($admin);
    expect($this->get($url)->assertOk()->getContent())->toContain('Valor cobrado: R$ 550,00');
});
