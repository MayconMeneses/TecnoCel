<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\CreditReminder;
use App\Domain\Reports\MonthCloseReminder;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\StoreReport;
use App\Domain\ServiceOrders\Actions\SummarizeOpenOrders;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Painel (D-35): etapas do fluxo das OS para quem ve ordens e, para quem ve relatorios, o resumo do mes corrente no
 * fuso da loja (mesma camada Reports da tela de relatorios). Valores so para report.view.
 */
final class PanelController extends Controller
{
    public function __invoke(Request $request, SummarizeOpenOrders $resumo): View
    {
        /** @var User $ator */
        $ator = $request->user();
        $fluxo = Gate::forUser($ator)->allows('viewAny', ServiceOrder::class) ? $resumo->handle($ator) : null;
        $mes = null;
        if ($ator->hasPermission(Permission::ReportView)) {
            $escolha = PeriodChoice::currentMonth();
            $mes = ['titulo' => $escolha->label(), 'relatorio' => StoreReport::build($escolha->period)];
        }

        return view('painel', ['fluxo' => $fluxo, 'mes' => $mes, 'fechamento' => MonthCloseReminder::for($ator), 'fiado' => CreditReminder::for($ator)]);
    }
}
