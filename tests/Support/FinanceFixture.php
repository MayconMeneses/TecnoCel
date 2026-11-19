<?php

namespace Tests\Support;

use App\Domain\Finance\Actions\RecordAdjustment;
use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\Actions\RefundPayment;
use App\Domain\Finance\Data\OrderBalance;
use App\Domain\Finance\Models\FinancialAdjustment;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/** Apoio dos testes de dinheiro da OS (lote 3.2): OS com orcamento de 550,00 aprovado, pagamentos, estornos e ajustes. */
final class FinanceFixture
{
    /** OS em conserto com a versao de 550,00 aprovada de verdade. */
    public static function aprovada(User $admin, int $loja = RlsFixture::LOJA_A): ServiceOrder
    {
        $os = QuoteFixture::osEmDiagnostico($loja);
        $v = QuoteFixture::enviar($admin, QuoteFixture::rascunho($admin, $os));
        $versao = QuoteFixture::versaoDaOs($v);
        RlsFixture::em($loja, fn () => app(ApproveQuote::class)->handle($admin, $v->id, QuoteDecisionChannel::InPerson, 'Maria da Silva', ApprovalPart::Available, $versao));

        return TransitionFixture::recarregar($os);
    }

    /** OS entregue com valor cobrado de 550,00. */
    public static function entregue(User $admin, int $loja = RlsFixture::LOJA_A): ServiceOrder
    {
        $os = TransitionFixture::agir($admin, self::aprovada($admin, $loja), T::CompleteService);
        RlsFixture::em($loja, fn () => app(DeliverServiceOrder::class)->handle($admin, $os->id, 'Maria da Silva', $os->version));

        return TransitionFixture::recarregar($os);
    }

    public static function chave(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function pagar(User $ator, ServiceOrder $os, string $valor, ?string $chave = null, string $metodo = 'pix'): Payment
    {
        return RlsFixture::em($os->store_id, fn () => app(RecordPayment::class)->handle($ator, $os->id, $metodo, $valor, $chave ?? self::chave()));
    }

    public static function estornar(User $ator, Payment $p, string $valor, string $motivo = 'Cliente desistiu do serviço', ?string $chave = null): Payment
    {
        return RlsFixture::em($p->store_id, fn () => app(RefundPayment::class)->handle($ator, $p->id, $valor, $motivo, $chave ?? self::chave()));
    }

    public static function ajustar(User $ator, ServiceOrder $os, string $tipo, string $valor, string $motivo = 'Cortesia da loja'): FinancialAdjustment
    {
        return RlsFixture::em($os->store_id, fn () => app(RecordAdjustment::class)->handle($ator, $os->id, $tipo, $valor, $motivo));
    }

    public static function saldo(ServiceOrder $os): OrderBalance
    {
        return RlsFixture::em($os->store_id, fn () => OrderBalanceCalculator::for(ServiceOrder::query()->findOrFail($os->id)));
    }
}
