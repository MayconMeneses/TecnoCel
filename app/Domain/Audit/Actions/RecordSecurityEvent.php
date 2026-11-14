<?php

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Support\Security\SecurityContext;
use App\Support\Security\SecurityLog;
use Illuminate\Database\Connection;

/**
 * Grava o evento em security_events (sem RETURNING, por causa da RLS P4) e, depois do commit, no canal de log
 * "security" em JSON. O contexto passa por SecurityContext (sem senha, token, segredo nem dado pessoal).
 * Com store_id preenchido, o chamador deve estar dentro de StoreContext (a RLS exige a mesma loja).
 */
final class RecordSecurityEvent
{
    /** @param  array<string, scalar|null>  $context */
    public function handle(
        Connection $conn,
        SecurityEventType $type,
        ?int $storeId,
        array $context = [],
        SecurityEventSeverity $severity = SecurityEventSeverity::Info,
        ?int $userId = null,
    ): void {
        $limpo = SecurityContext::clean($context);
        $conn->table('security_events')->insert([
            'store_id' => $storeId,
            'user_id' => $userId,
            'type' => $type->value,
            'severity' => $severity->value,
            'context' => json_encode($limpo, JSON_THROW_ON_ERROR),
            'occurred_at' => now()->format('Y-m-d H:i:sP'),
        ]);
        $conn->afterCommit(fn () => SecurityLog::write($severity, $type->value, ['store_id' => $storeId] + $limpo));
    }
}
