<?php

namespace App\Http\Controllers;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\ReportCsv;
use App\Domain\Reports\StoreReport;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exportacao do relatorio em CSV (D-29, R-6; PERMISSIONS_MATRIX: report.export com MFA e senha recente). A rota ja
 * passa por can:report.export e password.confirm; aqui a permissao e a senha recente sao conferidas de novo, e cada
 * exportacao grava security_events (export_generated) so com o tipo e os dias do periodo.
 */
final class ReportExportController extends Controller
{
    public function __invoke(Request $request, CurrentStore $loja, RecordSecurityEvent $registro): Response
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize(Permission::ReportExport->value);
        if (! RecentPasswordConfirmation::isFresh()) {
            return redirect()->guest(route('password.confirm'));
        }

        try {
            $escolha = PeriodChoice::parse($request->only(['tipo', 'ano', 'mes', 'de', 'ate']));
        } catch (InvalidArgumentException) {
            abort(422);
        }
        $csv = ReportCsv::render($escolha, StoreReport::build($escolha->period));

        $registro->handle(DB::connection(), SecurityEventType::ExportGenerated, $loja->require(), [
            'report' => 'indicadores',
            'kind' => $escolha->kind,
            'first_day' => $escolha->firstDay,
            'last_day' => $escolha->lastDay,
        ], userId: $user->id);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.ReportCsv::filename($escolha).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
