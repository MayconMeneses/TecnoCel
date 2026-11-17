<?php

use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Payments\ConfirmedPaymentCheck;
use App\Support\Money\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture;
use Tests\Support\TransitionFixture as X;

// G2-01 (OS-008, OS-009, OS-010, OS-D08, OS-D09): o motor recusa transicao invalida, papel sem permissao e motivo ausente;
// request_key repetido devolve o resultado ja gravado; versao antiga vira 409; cada transicao grava um evento.
beforeEach(fn () => A::isolarCache());

it('cada transicao grava status, evento com ator, de e para, e incrementa a versao', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    $v0 = $os->version;

    $os = X::agir($tec, $os, T::StartDiagnosis);

    expect($os->status)->toBe(St::InDiagnosis)->and($os->version)->toBe($v0 + 1);
    $eventos = X::eventos($os);
    expect($eventos)->toHaveCount(1)
        ->and($eventos[0]->type)->toBe('status_changed')->and($eventos[0]->action)->toBe('iniciar_diagnostico')
        ->and($eventos[0]->from_status)->toBe('recebido')->and($eventos[0]->to_status)->toBe('em_diagnostico')
        ->and((int) $eventos[0]->actor_user_id)->toBe($tec->id);
});

it('transicao invalida para o estado atual e recusada sem gravar nada', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());

    foreach ([T::SendQuote, T::CompleteService, T::RegisterDelivery, T::BackToRepair, T::PartReceived] as $acao) {
        expect(fn () => X::agir($admin, $os, $acao, motivo: 'qualquer motivo'))->toThrow(ValidationException::class);
    }
    expect(X::recarregar($os)->status)->toBe(St::Received)->and(X::eventos($os))->toBe([]);
});

it('papel sem permissao e recusado (403) e nada e gravado', function () {
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    $os = X::levar($os, 'aguardando_aprovacao');

    expect(fn () => X::agir($tec, $os, T::RefuseQuote))->toThrow(AuthorizationException::class)
        ->and(fn () => X::agir($tec, $os, T::ApprovePartAvailable))->toThrow(AuthorizationException::class);
    expect(X::recarregar($os)->status)->toBe(St::AwaitingApproval);
});

it('tecnico nao atribuido a OS e recusado mesmo com a permissao do papel', function () {
    $dono = X::tecnico();
    $outro = X::tecnico();
    $os = X::os(F::LOJA_A, $dono);

    expect(fn () => X::agir($outro, $os, T::StartDiagnosis))->toThrow(AuthorizationException::class);
    expect(X::agir($dono, $os, T::StartDiagnosis)->status)->toBe(St::InDiagnosis);
});

it('motivo e obrigatorio em cancelar, devolver sem conserto, voltar para conserto, peca faltante e novo defeito', function () {
    $admin = X::admin();
    $casos = [
        [T::Cancel, 'recebido'],
        [T::ReturnUnrepaired, 'em_conserto'],
        [T::BackToRepair, 'pronto_consertado'],
        [T::MissingPart, 'em_conserto'],
        [T::NewDefect, 'em_conserto'],
    ];
    foreach ($casos as [$acao, $estado]) {
        $os = X::os(F::LOJA_A, X::tecnico());
        $os = $estado === 'recebido' ? $os : X::levar($os, $estado, $admin);
        foreach ([null, '', '   '] as $vazio) {
            expect(fn () => X::agir($admin, $os, $acao, motivo: $vazio))->toThrow(ValidationException::class, 'motivo');
        }
        expect(X::recarregar($os)->status)->toBe($os->status);
        expect(X::agir($admin, $os, $acao, motivo: 'Motivo informado pelo funcionario')->status)->not->toBe($os->status);
    }
});

it('motivo acima de 500 caracteres e recusado', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());

    expect(fn () => X::agir($admin, $os, T::Cancel, motivo: str_repeat('a', 501)))->toThrow(ValidationException::class);
});

it('recusar orcamento (D-14) marca nao consertado e grava so ator e hora, ignorando qualquer motivo', function () {
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'aguardando_aprovacao');

    $os = X::agir(X::admin(), $os, T::RefuseQuote, motivo: 'texto que deve ser descartado');

    expect($os->status)->toBe(St::ReadyForPickup)->and($os->outcome)->toBe(ServiceOrderOutcome::NotRepaired)->and($os->made_available_at)->not->toBeNull();
    $e = collect(X::eventos($os))->last();
    expect($e->type)->toBe('quote_refused')->and($e->reason)->toBeNull()->and($e->actor_user_id)->not->toBeNull();
});

it('devolver sem conserto (D-15) funciona de diagnostico, aguardando peca e conserto, com outcome not_repaired', function () {
    $admin = X::admin();
    foreach (['em_diagnostico', 'aguardando_peca', 'em_conserto'] as $estado) {
        $os = X::levar(X::os(F::LOJA_A, X::tecnico()), $estado, $admin);
        $os = X::agir($admin, $os, T::ReturnUnrepaired, motivo: 'Placa sem reparo');
        expect($os->status)->toBe(St::ReadyForPickup)->and($os->outcome)->toBe(ServiceOrderOutcome::NotRepaired)->and($os->completed_at)->toBeNull();
    }
});

it('concluir servico marca consertado com termino; voltar para conserto (D-16) zera outcome e disponibilizacao', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'pronto_consertado', $admin);
    expect($os->outcome)->toBe(ServiceOrderOutcome::Repaired)->and($os->completed_at)->not->toBeNull();

    $os = X::agir($admin, $os, T::BackToRepair, motivo: 'Cliente voltou antes de retirar');

    expect($os->status)->toBe(St::InRepair)->and($os->outcome)->toBeNull()->and($os->completed_at)->toBeNull()->and($os->made_available_at)->toBeNull();
});

it('voltar para conserto so vale com outcome consertado; devolvido sem conserto e recusado', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'pronto_sem_conserto', $admin);

    expect(fn () => X::agir($admin, $os, T::BackToRepair, motivo: 'tentativa'))->toThrow(ValidationException::class);
});

it('cancelar so de recebido ou em diagnostico; de aguardando aprovacao em diante e recusado', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    expect(X::agir($admin, $os, T::Cancel, motivo: 'Cliente desistiu')->status)->toBe(St::Cancelled);

    $os2 = X::levar(X::os(F::LOJA_A, X::tecnico()), 'em_diagnostico', $admin);
    expect(X::agir($admin, $os2, T::Cancel, motivo: 'Cliente desistiu')->status)->toBe(St::Cancelled);

    $os3 = X::levar(X::os(F::LOJA_A, X::tecnico()), 'aguardando_aprovacao', $admin);
    expect(fn () => X::agir($admin, $os3, T::Cancel, motivo: 'Tarde demais'))->toThrow(ValidationException::class);
});

it('T-08: cancelar e barrado quando ha pagamento confirmado (ponto de verificacao); sem pagamento passa', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    // Hoje a tabela payments nao existe: a verificacao real devolve "sem pagamento".
    expect(F::em(F::LOJA_A, fn () => app(ConfirmedPaymentCheck::class)->exists(ServiceOrder::query()->findOrFail($os->id))))->toBeFalse();

    app()->instance(ConfirmedPaymentCheck::class, new class extends ConfirmedPaymentCheck
    {
        public function exists(ServiceOrder $os): bool
        {
            return true;
        }
    });
    expect(fn () => X::agir($admin, $os, T::Cancel, motivo: 'Cliente desistiu'))->toThrow(ValidationException::class, 'pagamento confirmado');
    expect(X::recarregar($os)->status)->toBe(St::Received);
});

it('atendente e tecnico nao cancelam; so quem tem service_order.cancel', function () {
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    $atd = ServiceOrderFixture::atendente();

    expect(fn () => X::agir($atd, $os, T::Cancel, motivo: 'x'))->toThrow(AuthorizationException::class)
        ->and(fn () => X::agir($tec, $os, T::Cancel, motivo: 'x'))->toThrow(AuthorizationException::class);
});

it('iniciar diagnostico sem tecnico atribuido e recusado com mensagem amigavel (o banco exigiria o tecnico)', function () {
    $os = X::os(F::LOJA_A);

    expect(fn () => X::agir(X::admin(), $os, T::StartDiagnosis))->toThrow(ValidationException::class, 'técnico');
});

it('garantia coberta so vale para retorno em garantia', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'em_diagnostico', $admin);

    expect(fn () => X::agir($admin, $os, T::WarrantyCoveredStartRepair))->toThrow(ValidationException::class, 'garantia');
});

it('entrega exige nome de quem retirou e valor; fixa o valor e e terminal', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'pronto_consertado', $admin);

    expect(fn () => X::agir($admin, $os, T::RegisterDelivery, valor: Money::ofCents(5000)))->toThrow(ValidationException::class)
        ->and(fn () => X::agir($admin, $os, T::RegisterDelivery, retirou: 'Fulano'))->toThrow(ValidationException::class);
    $os = X::agir($admin, $os, T::RegisterDelivery, retirou: ' Fulano de Tal ', valor: Money::ofCents(5000));

    expect($os->status)->toBe(St::Delivered)->and($os->delivered_to_name)->toBe('Fulano de Tal')
        ->and($os->charged_base_amount)->toBe('50.00')->and($os->delivered_at)->not->toBeNull()
        ->and($os->outcome)->toBe(ServiceOrderOutcome::Repaired);
    expect(collect(X::eventos($os))->last()->type)->toBe('delivered');
    foreach (T::cases() as $acao) {
        expect(fn () => X::agir($admin, $os, $acao, motivo: 'x', retirou: 'y', valor: Money::zero()))->toThrow(ValidationException::class);
    }
});

it('entrega de aparelho devolvido sem conserto nao aceita valor cobrado', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'pronto_sem_conserto', $admin);

    expect(fn () => X::agir($admin, $os, T::RegisterDelivery, retirou: 'Fulano', valor: Money::ofCents(100)))->toThrow(ValidationException::class);
    $os = X::agir($admin, $os, T::RegisterDelivery, retirou: 'Fulano', valor: Money::zero());
    expect($os->status)->toBe(St::Delivered)->and($os->outcome)->toBe(ServiceOrderOutcome::NotRepaired)->and($os->charged_base_amount)->toBe('0.00');
});

it('request_key repetido devolve o resultado ja gravado sem segundo evento nem erro de versao', function () {
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    $chave = bin2hex(random_bytes(16));
    $versao = $os->version;

    $primeiro = X::agir($tec, $os, T::StartDiagnosis, chave: $chave, versao: $versao);
    $segundo = X::agir($tec, $os, T::StartDiagnosis, chave: $chave, versao: $versao);

    expect($segundo->status)->toBe(St::InDiagnosis)->and($segundo->version)->toBe($primeiro->version)
        ->and(X::eventos($os))->toHaveCount(1);
});

it('request_key repetido com outra acao e recusado e chave malformada tambem', function () {
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    $chave = bin2hex(random_bytes(16));
    X::agir($tec, $os, T::StartDiagnosis, chave: $chave);

    expect(fn () => X::agir(X::admin(), $os, T::Cancel, motivo: 'x', chave: $chave))->toThrow(ValidationException::class)
        ->and(fn () => X::agir($tec, $os, T::StartDiagnosis, chave: 'curta'))->toThrow(ValidationException::class);
});

it('versao desatualizada da tela vira 409 amigavel e nao grava', function () {
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);

    expect(fn () => X::agir($tec, $os, T::StartDiagnosis, versao: $os->version - 1))->toThrow(StaleServiceOrderException::class);
    try {
        X::agir($tec, $os, T::StartDiagnosis, versao: 999);
    } catch (StaleServiceOrderException $e) {
        expect($e->getStatusCode())->toBe(409)->and($e->getMessage())->toContain('Recarregue');
    }
    expect(X::recarregar($os)->status)->toBe(St::Received);
});

it('OS de outra loja responde como inexistente (404) e nenhum evento nasce', function () {
    $adminA = X::admin(F::LOJA_A);
    $osB = X::os(F::LOJA_B);

    expect(fn () => F::em(F::LOJA_A, fn () => app(TransitionServiceOrder::class)->handle($adminA, $osB->id, T::Cancel, new TransitionRequest(1, 'x'))))
        ->toThrow(ModelNotFoundException::class);
    expect(X::eventos($osB))->toBe([]);
});

it('ator de outra loja nao age em OS da loja (404 pelo contexto, nunca grava)', function () {
    $adminB = X::admin(F::LOJA_B);
    $osA = X::os(F::LOJA_A);

    expect(fn () => F::em(F::LOJA_B, fn () => app(TransitionServiceOrder::class)->handle($adminB, $osA->id, T::Cancel, new TransitionRequest(1, 'x'))))
        ->toThrow(ModelNotFoundException::class);
    expect(X::recarregar($osA)->status)->toBe(St::Received);
});
