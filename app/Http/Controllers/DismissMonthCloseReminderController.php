<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\MonthCloseReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** O "x" do lembrete de fechamento do mes (D-68): grava que esta pessoa fechou o lembrete deste mes e volta ao painel. */
final class DismissMonthCloseReminderController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $ator */
        $ator = $request->user();
        abort_unless($ator->hasPermission(Permission::ReportView), 403);
        MonthCloseReminder::dismiss($ator);

        return redirect()->route('painel');
    }
}
