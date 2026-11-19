<?php

use App\Domain\Communication\Actions\RecordConsent;
use App\Domain\Communication\ConsentChecker;
use App\Domain\Communication\Enums\ConsentPurpose as P;
use App\Domain\Communication\Models\CommunicationConsent;
use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Customers\Consents;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 4.1 (REQ-034, OS-022, G4-01 parte): livro de consentimento por finalidade e tarefa de pos-venda na entrega.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** Cliente da loja com WhatsApp proprio (numero sorteado, para nao colidir com outros testes). */
function clienteComWhatsApp(int $loja = F::LOJA_A): Customer
{
    $c = C::criar($loja);
    $numero = '+5585'.random_int(900000000, 999999999);
    F::em($loja, fn () => DB::table('customers')->where('id', $c->id)->update(['whatsapp_phone' => $numero]));

    return F::em($loja, fn () => Customer::query()->findOrFail($c->id));
}

function registrar(User $ator, Customer $c, string $finalidade, string $status, string $origem = 'counter'): ?CommunicationConsent
{
    return F::em($c->store_id, fn () => app(RecordConsent::class)->handle($ator, $c->id, $finalidade, $status, $origem));
}

function ativo(Customer $c, P $p): bool
{
    return F::em($c->store_id, fn () => ConsentChecker::isGranted($c->id, $p));
}

it('G4-01: sem registro nao ha consentimento; autorizar e revogar inserem linhas e vale a mais recente', function () {
    $atd = S::atendente();
    $c = clienteComWhatsApp();

    expect(ativo($c, P::AfterSales))->toBeFalse();
    $g = registrar($atd, $c, 'after_sales', 'granted');
    expect($g->consent_text_version)->toBe(config('whatsapp.consent.text_version'))->and($g->recorded_by_user_id)->toBe($atd->id)
        ->and(ativo($c, P::AfterSales))->toBeTrue()->and(ativo($c, P::OsUpdates))->toBeFalse();
    expect(registrar($atd, $c, 'after_sales', 'granted'))->toBeNull(); // mesmo estado nao cria linha
    registrar($atd, $c, 'after_sales', 'revoked', 'signed_form');

    expect(ativo($c, P::AfterSales))->toBeFalse()
        ->and(F::em(F::LOJA_A, fn () => CommunicationConsent::query()->where('customer_id', $c->id)->count()))->toBe(2);
});

it('autorizacao exige WhatsApp cadastrado, finalidade e origem validas, e customers.manage', function () {
    $atd = S::atendente();
    $semWhats = C::criar();
    $c = clienteComWhatsApp();

    expect(fn () => registrar($atd, $semWhats, 'after_sales', 'granted'))->toThrow(ValidationException::class, 'WhatsApp')
        ->and(fn () => registrar($atd, $c, 'marketing', 'granted'))->toThrow(ValidationException::class)
        ->and(fn () => registrar($atd, $c, 'after_sales', 'granted', 'customer_message'))->toThrow(ValidationException::class)
        ->and(fn () => registrar(X::tecnico(), $c, 'after_sales', 'granted'))->toThrow(AuthorizationException::class);
});

it('OS-022: a entrega de OS consertada cria a tarefa de pos-venda para 7 dias depois; recusa nao cria', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $entregue = X::recarregar($os);
    $tarefa = F::em(F::LOJA_A, fn () => CustomerFollowUp::query()->where('service_order_id', $os->id)->firstOrFail());

    expect($tarefa->status)->toBe('pending')->and($tarefa->kind)->toBe('after_sales_7d')->and($tarefa->customer_id)->toBe($entregue->customer_id)
        ->and($tarefa->due_at->equalTo($entregue->delivered_at->copy()->addDays(7)))->toBeTrue();

    $recusada = Q::osEmDiagnostico();
    $v = Q::enviar($admin, Q::rascunho($admin, $recusada));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(RefuseQuote::class)->handle($admin, $v->id, $versao));
    $recusada = X::recarregar($recusada);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $recusada->id, 'Maria', $recusada->version));
    expect(F::em(F::LOJA_A, fn () => CustomerFollowUp::query()->where('service_order_id', $recusada->id)->exists()))->toBeFalse();
});

it('revogar o pos-venda no balcao cancela a tarefa pendente do cliente', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $cliente = F::em(F::LOJA_A, fn () => Customer::query()->findOrFail(ServiceOrder::query()->findOrFail($os->id)->customer_id));
    F::em(F::LOJA_A, fn () => DB::table('customers')->where('id', $cliente->id)->update(['whatsapp_phone' => '+5585'.random_int(900000000, 999999999)]));
    $cliente = F::em(F::LOJA_A, fn () => Customer::query()->findOrFail($cliente->id));
    registrar($admin, $cliente, 'after_sales', 'granted');

    registrar($admin, $cliente, 'after_sales', 'revoked');

    $tarefa = F::em(F::LOJA_A, fn () => CustomerFollowUp::query()->where('service_order_id', $os->id)->firstOrFail());
    expect($tarefa->status)->toBe('cancelled')->and($tarefa->cancel_reason)->toBe('sem_consentimento');
});

it('tela do cliente: atendente autoriza e revoga; tecnico nao ve o cadastro', function () {
    $atd = S::atendente();
    $c = clienteComWhatsApp();

    F::em(F::LOJA_A, function () use ($atd, $c): void {
        $this->actingAs($atd);
        Livewire::test(Consents::class, ['customerId' => $c->id])->assertSee('sem registro (não envia)')->assertSee(config('whatsapp.consent.text_version'))
            ->call('record', 'os_updates', 'granted')->assertSee('Preferência registrada.')->assertSee('autorizado')
            ->call('record', 'os_updates', 'revoked')->assertSee('revogado (não envia)');
    });
    C::como(X::tecnico());
    $this->get(route('clientes.show', ['customer' => $c->public_id]))->assertForbidden();
});
