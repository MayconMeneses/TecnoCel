<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\CreditReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** O "x" do aviso de fiado (D-72): esconde aquele fiado ate o proximo aviso (15 dias) e volta ao painel. */
final class DismissCreditReminderController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $ator */
        $ator = $request->user();
        abort_unless($ator->hasPermission(Permission::ReportView), 403);
        $chave = (string) $request->input('key', '');
        if (preg_match('/^(debt|os):\d{1,18}$/', $chave) === 1) {
            CreditReminder::dismiss($ator, $chave);
        }

        return redirect()->route('painel');
    }
}
