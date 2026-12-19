<?php

namespace App\Domain\Identity\Providers;

use App\Domain\Customers\Models\Customer;
use App\Domain\Customers\Policies\CustomerPolicy;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Policies\UserPolicy;
use App\Domain\Licensing\BillingStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use App\Domain\ServiceOrders\Policies\ServiceOrderAttachmentPolicy;
use App\Domain\ServiceOrders\Policies\ServiceOrderPolicy;
use App\Domain\SupportMode\SupportAccess;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Autorizacao (D-19): uma habilidade do Gate por Permission e as Policies. Negar por padrao: habilidade nao
 * definida e usuario sem a permissao efetiva recebem false. Nenhum gancho global libera tudo: ninguem e superusuario.
 */
final class AuthorizationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Uma por requisicao: as permissoes do Suporte nunca passam de uma requisicao (ou tarefa) para outra.
        $this->app->scoped(SupportAccess::class);
        // D-86: o resumo da mensalidade e lido uma vez por requisicao (ou tarefa) e nunca passa para a seguinte.
        $this->app->scoped(BillingStatus::class);
    }

    public function boot(): void
    {
        foreach (Permission::cases() as $permissao) {
            Gate::define($permissao->value, fn (?User $user): bool => $user instanceof User && $user->hasPermission($permissao));
        }
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(ServiceOrder::class, ServiceOrderPolicy::class);
        Gate::policy(ServiceOrderAttachment::class, ServiceOrderAttachmentPolicy::class);
    }
}
