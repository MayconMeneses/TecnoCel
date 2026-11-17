<?php

namespace App\Domain\ServiceOrders\Data;

use App\Domain\Identity\Enums\Permission;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;

/** Uma linha da tabela de transicoes. Quem tem qualquer uma das permissoes pode agir. */
final readonly class TransitionRule
{
    /**
     * @param  list<ServiceOrderStatus>  $from
     * @param  list<Permission>  $permissions  basta uma delas (a permissao e a unica autoridade; nunca o nome do papel)
     * @param  ?ServiceOrderOutcome  $outcome  desfecho gravado em $to (nulo quando $to nao tem desfecho)
     * @param  ?ServiceOrderOutcome  $requiresOutcome  desfecho exigido no estado de origem (D-16: so "consertado" volta)
     */
    public function __construct(
        public array $from,
        public ServiceOrderStatus $to,
        public array $permissions,
        public bool $reasonRequired,
        public ServiceOrderEventType $eventType,
        public ?ServiceOrderOutcome $outcome = null,
        public ?ServiceOrderOutcome $requiresOutcome = null,
    ) {}
}
