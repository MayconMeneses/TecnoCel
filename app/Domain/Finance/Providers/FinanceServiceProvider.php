<?php

namespace App\Domain\Finance\Providers;

use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Finance\Policies\PaymentPolicy;
use App\Domain\Finance\Policies\ServiceOrderCostPolicy;
use App\Domain\Finance\Policies\StoreExpensePolicy;
use App\Domain\Finance\Policies\StoreSalePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Dominio Finance (Fase 3): Policies dos lancamentos financeiros da OS. */
final class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(ServiceOrderCost::class, ServiceOrderCostPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        // D-42: despesas e vendas da loja.
        Gate::policy(StoreExpense::class, StoreExpensePolicy::class);
        Gate::policy(StoreSale::class, StoreSalePolicy::class);
    }
}
