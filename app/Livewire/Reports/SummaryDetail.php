<?php

namespace App\Livewire\Reports;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Reports\Period;
use App\Domain\Reports\SummaryEntries;
use App\Domain\Reports\SummaryTile;
use App\Livewire\Finance\PicksMonth;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detalhe do resumo do mes (D-119): a lista que forma o quadro tocado no painel, no mes escolhido, com a soma no alto.
 * So report.view, como o proprio resumo. As linhas e a soma vem da camada Reports (SummaryEntries).
 */
#[Layout('layouts.app')]
#[Title('Resumo do mês')]
final class SummaryDetail extends Component
{
    use PicksMonth;

    #[Locked]
    public string $quadro = '';

    public function mount(string $quadro): void
    {
        Gate::authorize(Permission::ReportView->value);
        abort_if(SummaryTile::tryFrom($quadro) === null, 404);
        $this->quadro = $quadro;
    }

    public function render(SummaryEntries $entradas): View
    {
        Gate::authorize(Permission::ReportView->value);
        $quadro = SummaryTile::from($this->quadro);
        $inicio = $this->mesEscolhido();
        $periodo = Period::month($inicio->year, $inicio->month);
        $soma = $entradas->totals($quadro, $periodo);
        $pagina = min($this->paginaEscolhida(), max(1, (int) ceil($soma['count'] / SummaryEntries::POR_PAGINA)));

        return view('livewire.reports.summary-detail', [
            'tile' => $quadro,
            'month' => $inicio,
            'total' => $soma['total'],
            'rows' => new LengthAwarePaginator($entradas->page($quadro, $periodo, $pagina), $soma['count'], SummaryEntries::POR_PAGINA, $pagina),
        ]);
    }
}
