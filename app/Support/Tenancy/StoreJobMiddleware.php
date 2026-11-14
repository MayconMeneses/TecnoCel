<?php

namespace App\Support\Tenancy;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Support\Security\SecurityLog;
use Closure;

/**
 * Middleware de job: recusa rodar sem store_id, exige contexto vazio e abre transacao com o novo contexto.
 * Loja suspensa ou inexistente: o job e pulado (nao roda, nao falha) e o fato vai para o log de seguranca.
 * Uso: public function middleware(): array { return [new StoreJobMiddleware]; }
 */
final class StoreJobMiddleware
{
    public function handle(object $job, Closure $next): mixed
    {
        if (! $job instanceof StoreScopedJob) {
            throw NoStoreContextException::semContexto();
        }
        $storeId = $job->storeId();
        if ($storeId >= 1 && ! app(StoreStatusGuard::class)->isActive($storeId)) {
            SecurityLog::write(SecurityEventSeverity::Warning, SecurityEventType::SuspendedStoreBlocked->value, ['store_id' => $storeId, 'channel' => 'job']);

            return null;
        }

        return app(StoreContext::class)->run($storeId, fn () => $next($job));
    }
}
