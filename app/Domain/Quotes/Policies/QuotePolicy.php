<?php

namespace App\Domain\Quotes\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/**
 * Orcamento da propria loja (PERMISSIONS_MATRIX secao 5): ADM e ATD criam rascunho, enviam, revisam e veem; o tecnico
 * nao ve valores (G-17). Consulta so Permission. A visibilidade da OS e conferida pelas Actions (ServiceOrderPolicy).
 */
final class QuotePolicy
{
    public function view(User $ator, QuoteVersion $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::QuoteView);
    }

    public function create(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id && $ator->hasPermission(Permission::QuoteDraft);
    }

    public function update(User $ator, QuoteVersion $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::QuoteDraft);
    }

    public function send(User $ator, QuoteVersion $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::QuoteSend);
    }

    public function revise(User $ator, QuoteVersion $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::QuoteRevise);
    }

    /** Registrar a decisao do cliente (aprovar ou recusar): ADM e ATD; tecnico nunca (D-05). */
    public function decide(User $ator, QuoteVersion $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::QuoteRecordDecision);
    }
}
