<?php

use App\Domain\Communication\Actions\ApplyOptOutMessage;
use App\Domain\Communication\Actions\RecordConsent;
use App\Domain\Communication\ConsentChecker;
use App\Domain\Communication\Enums\ConsentPurpose as P;
use App\Domain\Communication\Models\CommunicationConsent;
use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\Customers\Models\Customer;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WebhookFixture as W;
use Tests\Support\WhatsAppFixture;

// Lote 4.1, G4-07 (docs/WHATSAPP_INTEGRATION.md secao 6): "SAIR", "PARAR"... pelo WhatsApp revoga as duas finalidades
// e cancela o pos-venda, pelo webhook assinado de verdade (fila sync: o job roda no commit do POST).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    W::configurar();
});

/**
 * Cliente da OS entregue (com tarefa pendente), com WhatsApp sorteado e as duas finalidades autorizadas.
 *
 * @return array{0: Customer, 1: string, 2: ServiceOrder}
 */
function clienteAutorizado(int $loja = F::LOJA_A): array
{
    $admin = X::admin($loja);
    $os = M::entregue($admin, $loja);
    $numero = '5585'.random_int(900000000, 999999999);
    $cliente = F::em($loja, function () use ($os, $numero): Customer {
        $id = ServiceOrder::query()->findOrFail($os->id)->customer_id;
        DB::table('customers')->where('id', $id)->update(['whatsapp_phone' => '+'.$numero]);

        return Customer::query()->findOrFail($id);
    });
    foreach (['os_updates', 'after_sales'] as $finalidade) {
        F::em($loja, fn () => app(RecordConsent::class)->handle($admin, $cliente->id, $finalidade, 'granted', 'counter'));
    }

    return [$cliente, $numero, $os];
}

function mensagemDe(string $phoneNumberId, string $de, string $texto): string
{
    return (string) json_encode(['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => [
        'metadata' => ['phone_number_id' => $phoneNumberId],
        'messages' => [['id' => 'wamid.IN'.bin2hex(random_bytes(6)), 'from' => $de, 'timestamp' => (string) time(), 'type' => 'text', 'text' => ['body' => $texto]]],
    ]]]]]]);
}

it('G4-07: "Sair!" pelo WhatsApp revoga as duas finalidades e cancela o pos-venda pendente', function () {
    [$cliente, $numero, $os] = clienteAutorizado();
    $conta = WhatsAppFixture::conta(F::LOJA_A);

    W::post(mensagemDe($conta->phone_number_id, $numero, '  Sair! '))->assertOk();

    expect(F::em(F::LOJA_A, fn () => ConsentChecker::isGranted($cliente->id, P::AfterSales)))->toBeFalse()
        ->and(F::em(F::LOJA_A, fn () => ConsentChecker::isGranted($cliente->id, P::OsUpdates)))->toBeFalse();
    $linha = F::em(F::LOJA_A, fn () => ConsentChecker::current($cliente->id, P::AfterSales));
    $tarefa = F::em(F::LOJA_A, fn () => CustomerFollowUp::query()->where('service_order_id', $os->id)->firstOrFail());
    expect($linha->source->value)->toBe('customer_message')->and($linha->recorded_by_user_id)->toBeNull()
        ->and($tarefa->status)->toBe('cancelled')->and($tarefa->cancel_reason)->toBe('opt_out_cliente');
});

it('mensagem comum nao revoga; palavra no meio da frase tambem nao', function () {
    [$cliente, $numero] = clienteAutorizado();
    $conta = WhatsAppFixture::conta(F::LOJA_A);

    W::post(mensagemDe($conta->phone_number_id, $numero, 'Obrigado, o aparelho ficou ótimo'))->assertOk();
    W::post(mensagemDe($conta->phone_number_id, $numero, 'não quero sair da loja sem o carregador'))->assertOk();

    expect(F::em(F::LOJA_A, fn () => ConsentChecker::isGranted($cliente->id, P::AfterSales)))->toBeTrue();
});

it('isolamento: o opt-out chegando pelo numero da loja A nao revoga o cliente da loja B com o mesmo WhatsApp', function () {
    [$clienteB, $numero] = clienteAutorizado(F::LOJA_B);
    $contaA = WhatsAppFixture::conta(F::LOJA_A);

    W::post(mensagemDe($contaA->phone_number_id, $numero, 'PARAR'))->assertOk();

    expect(F::em(F::LOJA_B, fn () => ConsentChecker::isGranted($clienteB->id, P::AfterSales)))->toBeTrue();
});

it('palavras: sem acento, pontuacao e caixa; lista configuravel', function () {
    expect(ApplyOptOutMessage::isOptOut('parar.'))->toBeTrue()->and(ApplyOptOutMessage::isOptOut('Pare'))->toBeTrue()
        ->and(ApplyOptOutMessage::isOptOut('DESCADASTRÁR'))->toBeTrue()->and(ApplyOptOutMessage::isOptOut('quero sair'))->toBeFalse();
    config(['whatsapp.opt_out_keywords' => ['CHEGA']]);
    expect(ApplyOptOutMessage::isOptOut('chega'))->toBeTrue()->and(ApplyOptOutMessage::isOptOut('SAIR'))->toBeFalse();
    expect(CommunicationConsent::class)->toBeString();
});
