<?php

namespace App\Domain\Licensing;

use App\Domain\Identity\Enums\Permission;

/**
 * O que a loja bloqueada por falta de pagamento ainda pode fazer (D-86): ver as OS sem mudar nada e, o administrador,
 * abrir "Sua mensalidade". Vale para todos, inclusive o Suporte. Interseccao: ninguem ganha permissao que nao tinha.
 */
final class BillingBlock
{
    public const ALLOWED = [Permission::ServiceOrderViewAll, Permission::ServiceOrderViewAssigned, Permission::ServiceOrderViewValues,
        Permission::QuoteView, Permission::AttachmentView, Permission::BillingView];

    /**
     * @param  list<Permission>  $permissoes
     * @return list<Permission>
     */
    public static function restrict(array $permissoes): array
    {
        return array_values(array_filter($permissoes, fn (Permission $p): bool => in_array($p, self::ALLOWED, true)));
    }
}
