<?php

namespace App\Domain\Finance\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreRecurringExpense;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Encerra uma despesa fixa (D-51): para de lancar nos proximos meses; os lancamentos feitos ficam. */
class EndRecurringExpense
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, int $id): StoreRecurringExpense
    {
        Gate::forUser($ator)->authorize('create', StoreExpense::class);

        return DB::transaction(function () use ($ator, $id): StoreRecurringExpense {
            $fixa = StoreRecurringExpense::query()->lockForUpdate()->findOrFail($id);
            if ($fixa->ended_at === null) {
                $fixa->forceFill(['ended_at' => Carbon::now()])->save();
                $this->auditoria->handle($ator, AuditAction::RecurringExpenseEnded, $fixa->id, $fixa->public_id, $fixa->description, [], ['ended_at' => $fixa->ended_at]);
            }

            return $fixa->refresh();
        });
    }
}
