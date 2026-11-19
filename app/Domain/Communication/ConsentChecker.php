<?php

namespace App\Domain\Communication;

use App\Domain\Communication\Enums\ConsentPurpose;
use App\Domain\Communication\Models\CommunicationConsent;

/**
 * Consentimento ativo agora? (REQ-034, docs/database/02): vale a linha mais recente por cliente, canal e finalidade;
 * sem registro = sem consentimento = nao envia. O envio (lote 4.4) chama isto no momento do envio, nao so no
 * agendamento (G4-01).
 */
final class ConsentChecker
{
    public static function current(int $customerId, ConsentPurpose $finalidade): ?CommunicationConsent
    {
        return CommunicationConsent::query()
            ->where('customer_id', $customerId)->where('channel', 'whatsapp')->where('purpose', $finalidade)
            ->orderByDesc('occurred_at')->orderByDesc('id')->first();
    }

    public static function isGranted(int $customerId, ConsentPurpose $finalidade): bool
    {
        return self::current($customerId, $finalidade)?->status === 'granted';
    }
}
