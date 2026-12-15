<?php

namespace App\Domain\Finance\Card;

use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Finance\Models\StoreSale;
use App\Support\Money\Money;

/**
 * Texto dos detalhes do pagamento gravados (D-67) para a lista, o termo e o pagamento da OS: parcelas, total passado
 * no cartao e quem pagou o juros, ou valor entregue e troco. A taxa da maquininha fica em fee(), so para o admin.
 * Venda do carrinho le os detalhes do fechamento (um pagamento so para o carrinho todo).
 */
final class PaymentSummary
{
    public static function forSale(StoreSale $venda): ?string
    {
        $fonte = $venda->checkout_id !== null ? $venda->checkout : $venda;
        if ($fonte === null) {
            return null;
        }
        // D-72: o cartao e o dinheiro valem so para o pago na hora; a parte fiada nao entra no troco nem no total passado.
        $texto = self::of($fonte, ($fonte instanceof StoreCheckout ? $fonte->total : $venda->amount)->subtract($fonte->credit_amount));

        return $texto === null || ! $fonte instanceof StoreCheckout ? $texto : 'No carrinho: '.$texto;
    }

    public static function forPayment(Payment $pagamento): ?string
    {
        return self::of($pagamento, $pagamento->amount);
    }

    /** Taxa estimada da maquininha, para quem ve relatorios. */
    public static function fee(StoreSale|StoreCheckout|Payment $origem): ?string
    {
        $fonte = $origem instanceof StoreSale && $origem->checkout_id !== null ? $origem->checkout : $origem;

        return $fonte?->card_fee === null ? null : 'taxa estimada da maquininha '.$fonte->card_fee->format();
    }

    private static function of(StoreSale|StoreCheckout|Payment $fonte, Money $valor): ?string
    {
        if ($fonte->card_installments !== null && $fonte->card_surcharge !== null) {
            $total = $valor->add($fonte->card_surcharge);
            $quem = $fonte->card_fee_payer === CardFeePayer::Customer->value
                ? ($fonte->card_surcharge->isZero() ? '' : ' (inclui acréscimo de '.$fonte->card_surcharge->format().' pago pelo cliente)')
                : ' (taxa paga pela loja)';

            return $fonte->card_installments.'x no cartão: '.$total->format().$quem;
        }
        if ($fonte->cash_tendered !== null) {
            return 'Recebido '.$fonte->cash_tendered->format().' · troco '.$fonte->cash_tendered->subtract($valor)->format();
        }

        return null;
    }
}
