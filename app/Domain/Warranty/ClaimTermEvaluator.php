<?php

namespace App\Domain\Warranty;

use App\Domain\ServiceOrders\Models\ServiceOrder;
use Carbon\CarbonImmutable;

/**
 * Situacao do prazo na hora da reclamacao (WARRANTY_RULES secao 3, regra 5): a data de referencia (vicio oculto
 * evidenciado, ou o dia da reclamacao) comparada com o fim da garantia, em dias corridos no fuso da loja. Sem o parametro
 * juridico (G-13), o estado e pending_definition e nada e calculado. Com item reclamado vale o prazo do item; senao,
 * legal mais contratual. O resultado e gravado na reclamacao e nao muda depois.
 */
final class ClaimTermEvaluator
{
    /** @return array{term_state: string, term_basis: ?string, term_days: ?int, term_ends_on: ?string} */
    public static function evaluate(ServiceOrder $original, ?int $itemId, CarbonImmutable $referencia): array
    {
        $prazo = WarrantyTermCalculator::for($original);
        if ($prazo === null || $prazo->legalEndsOn === null) {
            return ['term_state' => 'pending_definition', 'term_basis' => null, 'term_days' => null, 'term_ends_on' => null];
        }
        $fim = $prazo->contractualEndsOn;
        $dias = (int) $prazo->legalDays + $prazo->contractualExtraDays;
        if ($itemId !== null) {
            foreach ($prazo->items as $item) {
                if ($item['id'] === $itemId) {
                    $fim = $item['endsOn'];
                    $dias = (int) $prazo->legalDays + $item['extraDays'];
                }
            }
        }
        $dia = $referencia->setTimezone(WarrantyTermCalculator::TIMEZONE)->startOfDay();

        return [
            'term_state' => $fim !== null && $dia->lessThanOrEqualTo($fim) ? 'within_term' : 'expired',
            'term_basis' => $prazo->legalBasis,
            'term_days' => $dias,
            'term_ends_on' => $fim?->toDateString(),
        ];
    }
}
