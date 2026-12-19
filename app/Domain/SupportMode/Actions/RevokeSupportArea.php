<?php

namespace App\Domain\SupportMode\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\Queries\OpenSupportSession;
use App\Domain\SupportMode\SupportPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Administrador desfaz a liberacao de uma area (D-85). Fechar acesso nao pede senha; vale na proxima tela do suporte. */
final class RevokeSupportArea
{
    public function __construct(private readonly OpenSupportSession $sessoes, private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $admin, string $area): void
    {
        Gate::forUser($admin)->authorize(Permission::SupportRelease->value);
        DB::transaction(function () use ($admin, $area): void {
            $sessao = $this->sessoes->find();
            if ($sessao === null || ! in_array($area, SupportPermissions::AREAS, true)) {
                return;
            }
            $desfez = DB::table('support_grants')->where('support_session_id', $sessao['id'])->where('area', $area)->whereNull('revoked_at')
                ->update(['revoked_at' => now()->format('Y-m-d H:i:sP'), 'revoked_by_user_id' => $admin->id]);
            if ($desfez === 1) {
                $this->auditoria->handle($admin, AuditAction::SupportAreaRevoked, $sessao['id'], null, $sessao['email'], ['area' => SupportPermissions::AREA_LABELS[$area]], []);
            }
        });
    }
}
