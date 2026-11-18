<?php

namespace App\Domain\Quotes;

use App\Domain\Quotes\Data\QuoteDraftData;
use App\Domain\Quotes\Data\QuoteItemData;
use App\Domain\Quotes\Data\QuoteTotals;
use App\Support\Money\Money;
use Illuminate\Validation\ValidationException;

/**
 * Calculo unico do orcamento (FINANCIAL_RULES, EX-05): subtotal = soma de quantidade x preco; desconto fixo ou
 * percentual (pontos-base, arredondado uma vez, meio para cima); total = subtotal - desconto. Nunca ha desconto maior
 * que o subtotal. Tudo em centavos inteiros (D-20).
 */
final class QuoteCalculator
{
    public static function totals(QuoteDraftData $dados): QuoteTotals
    {
        return self::fromParts($dados->items, $dados->discountFixed, $dados->discountBasisPoints);
    }

    /** @param  list<QuoteItemData>  $itens */
    public static function fromParts(array $itens, ?Money $fixo, ?int $pontosBase): QuoteTotals
    {
        $subtotal = Money::zero();
        foreach ($itens as $item) {
            $subtotal = $subtotal->add($item->lineTotal());
        }
        $percentual = $fixo === null ? $pontosBase : null;
        $desconto = $fixo ?? ($percentual !== null ? $subtotal->percentage($percentual) : Money::zero());

        return self::fechar($subtotal, $desconto, $percentual);
    }

    public static function fechar(Money $subtotal, Money $desconto, ?int $pontosBase = null): QuoteTotals
    {
        if ($desconto->isNegative() || $desconto->greaterThan($subtotal)) {
            throw ValidationException::withMessages(['discountValue' => 'O desconto não pode ser maior que o subtotal.']);
        }

        return new QuoteTotals($subtotal, $desconto, $subtotal->subtract($desconto), $pontosBase);
    }
}
