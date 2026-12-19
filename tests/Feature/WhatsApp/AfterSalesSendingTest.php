<?php

use App\Domain\Communication\Actions\RecordConsent;
use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\BillingStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Actions\ToggleAfterSales;
use App\Domain\WhatsApp\Gateways\FakeGateway;
use App\Domain\WhatsApp\Gateways\GatewayResolver;
use App\Domain\WhatsApp\Jobs\DispatchDueFollowUps;
use App\Domain\WhatsApp\Jobs\SendWhatsAppMessage;
use App\Domain\WhatsApp\Models\WhatsAppMessage;
use App\Domain\WhatsApp\Sending\MessageOutcome;
use App\Domain\WhatsApp\Sending\SendClaim;
use App\Support\Tenancy\NoStoreContextException;
use App\Support\Tenancy\StoreContext;
use App\Support\Tenancy\StoreStatusGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\AuthFixture as A;
use Tests\Support\BillingFixture as B;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\SupportFixture as S;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WhatsAppFixture;

// Lote 4.4 (REQ-034, REQ-039, G4-01, G4-04, G4-08, QA-037): agendador por loja, uma mensagem por tarefa,
// revalidacao no envio, um worker so, falhas com espera e limite. FakeGateway (sem rede). A loja de teste acumula
// tarefas de outras execucoes: a deste teste vence em 2000-01-01, para ser a primeira do lote do agendador.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    app(FakeGateway::class)->reset();
});

/**
 * OS entregue com tarefa vencida, cliente com WhatsApp e consentimento, loja ligada, conta ativa e modelo aprovado.
 *
 * @return array{os: ServiceOrder, fone: string, cliente: int, admin: User}
 */
function posVendaPronto(bool $consentimento = true, bool $ligado = true, bool $modelo = true, int $loja = F::LOJA_A): array
{
    $admin = X::admin($loja);
    $os = M::entregue($admin, $loja);
    $fone = '+5585'.random_int(900000000, 999999999);
    $clienteId = F::em($loja, function () use ($os, $fone): int {
        $id = ServiceOrder::query()->findOrFail($os->id)->customer_id;
        DB::table('customers')->where('id', $id)->update(['whatsapp_phone' => $fone]);
        DB::table('customer_follow_ups')->where('service_order_id', $os->id)->update(['due_at' => '2000-01-01 00:00:00+00']);

        return $id;
    });
    if ($consentimento) {
        F::em($loja, fn () => app(RecordConsent::class)->handle($admin, $clienteId, 'after_sales', 'granted', 'counter'));
    }
    F::em($loja, fn () => app(ToggleAfterSales::class)->handle($admin, $ligado));
    $conta = WhatsAppFixture::conta($loja, ['status' => 'active', 'quality_rating' => 'green']);
    F::em($loja, fn () => DB::table('whatsapp_templates')->where('whatsapp_account_id', $conta->id)->where('purpose', 'after_sales')->where('status', 'APPROVED')->update(['status' => 'PAUSED']));
    if ($modelo) {
        WhatsAppFixture::template($conta, ['purpose' => 'after_sales', 'meta_name' => 'pos_venda_'.bin2hex(random_bytes(3)), 'status' => 'APPROVED']);
    }

    return ['os' => $os, 'fone' => $fone, 'cliente' => $clienteId, 'admin' => $admin];
}

function tarefaDa(ServiceOrder $os): CustomerFollowUp
{
    return F::em($os->store_id, fn () => CustomerFollowUp::query()->where('service_order_id', $os->id)->firstOrFail());
}

function mensagemDa(ServiceOrder $os): ?WhatsAppMessage
{
    return F::em($os->store_id, fn () => WhatsAppMessage::query()->where('service_order_id', $os->id)->where('kind', 'after_sales')->first());
}

function enviarAgora(int $loja, int $mensagemId): void
{
    (new SendWhatsAppMessage($loja, $mensagemId))->handle(app(StoreContext::class), app(StoreStatusGuard::class), app(GatewayResolver::class), app(BillingStatus::class));
}

/** @return list<array<string, mixed>> envios do FakeGateway para o telefone */
function enviosPara(string $fone): array
{
    return array_values(array_filter(app(FakeGateway::class)->sent(), fn (array $e) => $e['to'] === $fone));
}

it('tarefa vencida e elegivel vira uma mensagem enviada; rodar o agendador de novo nao duplica (QA-037)', function () {
    $c = posVendaPronto();

    $this->artisan('whatsapp:dispatch-due')->assertSuccessful();
    $this->artisan('whatsapp:dispatch-due')->assertSuccessful();

    $m = mensagemDa($c['os']);
    expect($m->status)->toBe('sent')->and($m->wamid)->toStartWith('wamid.FAKE')->and($m->attempts)->toBe(1)
        ->and($m->follow_up_id)->toBe(tarefaDa($c['os'])->id)->and(tarefaDa($c['os'])->status)->toBe('sent')
        ->and(enviosPara($c['fone']))->toHaveCount(1);
});

it('sem elegibilidade no agendamento a tarefa e cancelada com o motivo e nada e enviado', function (array $opcoes, string $motivo) {
    $c = posVendaPronto(...$opcoes);

    DispatchDueFollowUps::dispatchSync(F::LOJA_A);

    expect(tarefaDa($c['os'])->status)->toBe('cancelled')->and(tarefaDa($c['os'])->cancel_reason)->toBe($motivo)
        ->and(mensagemDa($c['os']))->toBeNull()->and(enviosPara($c['fone']))->toBe([]);
})->with([
    'recurso desligado (D-09)' => [['ligado' => false], 'recurso_desligado'],
    'sem consentimento (G4-01)' => [['consentimento' => false], 'sem_consentimento'],
    'sem modelo aprovado' => [['modelo' => false], 'sem_modelo_aprovado'],
]);

it('G4-01: consentimento revogado entre o agendamento e o envio cancela a mensagem na hora do envio', function () {
    $c = posVendaPronto();
    Queue::fake([SendWhatsAppMessage::class]);
    DispatchDueFollowUps::dispatchSync(F::LOJA_A);
    $m = mensagemDa($c['os']);
    expect($m->status)->toBe('queued');

    F::em(F::LOJA_A, fn () => app(RecordConsent::class)->handle($c['admin'], $c['cliente'], 'after_sales', 'revoked', 'counter'));
    enviarAgora(F::LOJA_A, $m->id);

    expect(mensagemDa($c['os'])->status)->toBe('cancelled')->and(mensagemDa($c['os'])->cancel_reason)->toBe('sem_consentimento')
        ->and(enviosPara($c['fone']))->toBe([]);
});

it('G4-04: so um worker assume a mensagem (UPDATE condicional); o segundo nao envia', function () {
    $c = posVendaPronto();
    Queue::fake([SendWhatsAppMessage::class]);
    DispatchDueFollowUps::dispatchSync(F::LOJA_A);
    $id = mensagemDa($c['os'])->id;

    $primeiro = F::em(F::LOJA_A, fn () => SendClaim::claim($id));
    $segundo = F::em(F::LOJA_A, fn () => SendClaim::claim($id));

    expect($primeiro)->not->toBeNull()->and($segundo)->toBeNull()->and(mensagemDa($c['os'])->status)->toBe('sending')->and(mensagemDa($c['os'])->attempts)->toBe(1);
});

it('falha transitoria volta para a fila com espera; no limite de tentativas vira falha e a tarefa e cancelada', function () {
    $c = posVendaPronto();
    Queue::fake([SendWhatsAppMessage::class]);
    DispatchDueFollowUps::dispatchSync(F::LOJA_A);
    $id = mensagemDa($c['os'])->id;
    // Com Queue::fake, ate o dispatchSync do envio e interceptado: o job roda direto aqui.
    $enviar = fn () => enviarAgora(F::LOJA_A, $id);

    app(FakeGateway::class)->failNextWithNetworkError();
    $enviar();
    $m = mensagemDa($c['os']);
    expect($m->status)->toBe('queued')->and($m->attempts)->toBe(1)->and($m->next_attempt_at->isFuture())->toBeTrue()->and($m->error_code)->toBe('network');

    F::em(F::LOJA_A, fn () => DB::table('whatsapp_messages')->where('id', $id)->update(['attempts' => SendWhatsAppMessage::MAX_ATTEMPTS - 1, 'next_attempt_at' => null]));
    app(FakeGateway::class)->failNextWithNetworkError();
    $enviar();
    expect(mensagemDa($c['os'])->status)->toBe('failed')->and(tarefaDa($c['os'])->status)->toBe('cancelled')->and(tarefaDa($c['os'])->cancel_reason)->toBe('falha_envio');
});

it('falha definitiva (modelo inexistente na Meta) vira falha na primeira tentativa', function () {
    $c = posVendaPronto();
    app(FakeGateway::class)->failNextWithCode(132001);

    DispatchDueFollowUps::dispatchSync(F::LOJA_A);

    expect(mensagemDa($c['os'])->status)->toBe('failed')->and(mensagemDa($c['os'])->error_code)->toBe('132001');
});

it('erro inesperado no envio encerra a mensagem para conferir, sem repetir e sem ficar presa em "sending"', function () {
    $c = posVendaPronto();
    Queue::fake([SendWhatsAppMessage::class]);
    DispatchDueFollowUps::dispatchSync(F::LOJA_A);
    $id = mensagemDa($c['os'])->id;
    app()->detectEnvironment(fn () => 'production'); // o gateway de teste e recusado em producao: excecao no meio do envio
    enviarAgora(F::LOJA_A, $id);
    app()->detectEnvironment(fn () => 'testing');
    enviarAgora(F::LOJA_A, $id); // nova entrega do job pela fila: nao reenvia

    expect(mensagemDa($c['os'])->status)->toBe('failed')->and(mensagemDa($c['os'])->error_code)->toBe(MessageOutcome::UNCONFIRMED)
        ->and(tarefaDa($c['os'])->cancel_reason)->toBe('envio_sem_confirmacao')->and(enviosPara($c['fone']))->toBe([]);
});

it('mensagem presa em "sending" (worker morto) e encerrada pelo agendador; a recente fica como esta', function () {
    $c = posVendaPronto();
    Queue::fake([SendWhatsAppMessage::class]);
    DispatchDueFollowUps::dispatchSync(F::LOJA_A);
    $id = mensagemDa($c['os'])->id;
    F::em(F::LOJA_A, fn () => SendClaim::claim($id));

    DispatchDueFollowUps::dispatchSync(F::LOJA_A);
    expect(mensagemDa($c['os'])->status)->toBe('sending');

    $this->travel(MessageOutcome::STALE_MINUTES + 1)->minutes();
    DispatchDueFollowUps::dispatchSync(F::LOJA_B);
    expect(mensagemDa($c['os'])->status)->toBe('sending'); // loja B nao mexe na A
    DispatchDueFollowUps::dispatchSync(F::LOJA_A);
    expect(mensagemDa($c['os'])->status)->toBe('failed')->and(mensagemDa($c['os'])->error_code)->toBe(MessageOutcome::UNCONFIRMED)
        ->and(tarefaDa($c['os'])->cancel_reason)->toBe('envio_sem_confirmacao')->and(enviosPara($c['fone']))->toBe([]);
});

it('G4-08: job sem loja falha; loja suspensa e pulada sem enviar', function () {
    expect(fn () => enviarAgora(0, 1))->toThrow(NoStoreContextException::class)
        ->and(fn () => DispatchDueFollowUps::dispatchSync(0))->toThrow(Exception::class, 'loja');
    enviarAgora(303, 1); // 303 e a loja de teste suspensa
    expect(app(FakeGateway::class)->sent())->toBe([]);
});

it('isolamento: o agendador da loja B nao toca a tarefa vencida da loja A', function () {
    $c = posVendaPronto();

    DispatchDueFollowUps::dispatchSync(F::LOJA_B);

    expect(tarefaDa($c['os'])->status)->toBe('pending')->and(mensagemDa($c['os']))->toBeNull();
});

it('G-35: loja bloqueada por falta de pagamento nao agenda o pos-venda; a tarefa fica pendente e sai depois do pagamento', function () {
    $loja = S::loja()['store'];
    $c = posVendaPronto(loja: $loja);
    B::bloquear($loja);

    DispatchDueFollowUps::dispatchSync($loja);
    expect(tarefaDa($c['os'])->status)->toBe('pending')->and(mensagemDa($c['os']))->toBeNull()->and(enviosPara($c['fone']))->toBe([]);

    B::resumo($loja);
    DispatchDueFollowUps::dispatchSync($loja);
    expect(mensagemDa($c['os'])->status)->toBe('sent')->and(tarefaDa($c['os'])->status)->toBe('sent')->and(enviosPara($c['fone']))->toHaveCount(1);
});

it('G-35: mensagem ja na fila nao sai se a loja for bloqueada antes do envio', function () {
    $loja = S::loja()['store'];
    $c = posVendaPronto(loja: $loja);
    Queue::fake([SendWhatsAppMessage::class]);
    DispatchDueFollowUps::dispatchSync($loja);
    $m = mensagemDa($c['os']);
    B::bloquear($loja);

    enviarAgora($loja, $m->id);

    expect(mensagemDa($c['os'])->status)->toBe('queued')->and(mensagemDa($c['os'])->attempts)->toBe(0)->and(enviosPara($c['fone']))->toBe([]);
});
