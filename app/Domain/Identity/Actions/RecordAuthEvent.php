<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Support\Security\Fingerprint;
use App\Support\Tenancy\CurrentStore;
use App\Support\Tenancy\StoreContext;
use Closure;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Grava eventos de autenticacao em security_events (SEC-024). Sem e-mail nem IP em claro: so impressoes
 * digitais (Fingerprint). Com loja informada, grava dentro do contexto dela (RLS); se o contexto da requisicao
 * ja for essa loja, reaproveita; se for outra, recusa (nunca troca de loja no meio da requisicao).
 */
class RecordAuthEvent
{
    public function __construct(
        private readonly CurrentStore $current,
        private readonly StoreContext $context,
        private readonly RecordSecurityEvent $recorder,
    ) {}

    /** @param  array<string, scalar|null>  $context */
    public function handle(
        SecurityEventType $type,
        ?int $storeId,
        ?int $userId,
        array $context = [],
        SecurityEventSeverity $severity = SecurityEventSeverity::Info,
    ): void {
        if (request()->ip() !== null) {
            $context['ip_hash'] = Fingerprint::of((string) request()->ip());
        }
        $gravar = fn () => $this->recorder->handle(DB::connection(), $type, $storeId, $context, $severity, $userId);
        if ($storeId === null) {
            $gravar();

            return;
        }
        $this->inStore($storeId, $gravar);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function inStore(int $storeId, Closure $callback): mixed
    {
        if (! $this->current->has()) {
            return $this->context->run($storeId, $callback);
        }
        if ($this->current->id() !== $storeId) {
            throw new InvalidArgumentException('Contexto de loja diferente do evento.');
        }

        return $callback();
    }
}
