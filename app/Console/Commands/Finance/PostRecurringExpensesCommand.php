<?php

namespace App\Console\Commands\Finance;

use App\Domain\Finance\Actions\PostRecurringExpenses;
use App\Support\Tenancy\ActiveStores;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** Lanca as despesas fixas que vencem hoje ou ja venceram neste mes (D-51), uma loja ativa de cada vez. */
final class PostRecurringExpensesCommand extends Command
{
    protected $signature = 'expenses:post-recurring';

    protected $description = 'Lanca as despesas fixas do mes (aluguel, internet...) no dia do vencimento, por loja ativa.';

    public function handle(ActiveStores $lojas, PostRecurringExpenses $lancar): int
    {
        $agora = CarbonImmutable::now();
        foreach ($lojas->ids() as $id) {
            $this->line(sprintf('loja %d: %d despesa(s) fixa(s) lancada(s)', $id, $lancar->handle($id, $agora)));
        }

        return self::SUCCESS;
    }
}
