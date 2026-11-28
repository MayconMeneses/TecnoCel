<?php

namespace App\Livewire\Reports;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\MonthlyTrend;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\ServicedOrders;
use App\Domain\Reports\StoreReport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Relatorios mensal, anual e por periodo (REQ-029, D-29). So report.view (administrador, com MFA pelo middleware); a
 * loja vem da sessao. A tela so escolhe o periodo e mostra: os numeros vem da camada Reports (StoreReport).
 */
#[Layout('layouts.app')]
#[Title('Relatórios')]
final class Index extends Component
{
    public string $tipo = 'mes';

    public string $ano = '';

    public string $mes = '';

    public string $de = '';

    public string $ate = '';

    public function mount(): void
    {
        Gate::authorize(Permission::ReportView->value);
        $atual = PeriodChoice::currentMonth();
        $this->ano = (string) $atual->period->start->year;
        $this->mes = (string) $atual->period->start->month;
        // D-68: o lembrete de fechamento abre o mes que acabou (?ano=2026&mes=11); valor fora do formato e ignorado.
        $ano = request()->query('ano');
        $mes = request()->query('mes');
        if (is_string($ano) && is_string($mes) && preg_match('/^\d{4}$/', $ano) === 1 && preg_match('/^(?:[1-9]|1[0-2])$/', $mes) === 1) {
            $this->ano = $ano;
            $this->mes = $mes;
        }
        $this->de = $atual->firstDay;
        $this->ate = $atual->lastDay;
    }

    public function render(): View
    {
        Gate::authorize(Permission::ReportView->value);
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        try {
            $escolha = PeriodChoice::parse(['tipo' => $this->tipo, 'ano' => $this->ano, 'mes' => $this->mes, 'de' => $this->de, 'ate' => $this->ate]);
        } catch (InvalidArgumentException $e) {
            return view('livewire.reports.index', ['erro' => $e->getMessage(), 'escolha' => null, 'r' => null, 'tendencia' => [], 'canExport' => false, 'atendidas' => []]);
        }

        return view('livewire.reports.index', [
            'erro' => '',
            'escolha' => $escolha,
            'r' => StoreReport::build($escolha->period),
            // D-52: uma linha por OS concluida, com cliente e aparelho (so na tela; o CSV segue sem dado pessoal).
            'atendidas' => app(ServicedOrders::class)->list($escolha->period),
            'tendencia' => app(MonthlyTrend::class)->build($escolha->period),
            'canExport' => $ator->hasPermission(Permission::ReportExport),
        ]);
    }
}
