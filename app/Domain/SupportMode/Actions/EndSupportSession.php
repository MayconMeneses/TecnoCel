<?php

namespace App\Domain\SupportMode\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\Gateways\MasterApiGateway;
use App\Domain\SupportMode\Data\SupportSession;
use App\Domain\SupportMode\SupportAccess;
use App\Domain\SupportMode\SupportLinkLookup;
use App\Support\Tenancy\StoreContext;
use Illuminate\Support\Facades\DB;

/**
 * Fim da sessao de suporte: "saiu" (botao, avisa o Master com support.end, fora de transacao), "encerrada" (o Master
 * disse que nao vale mais) ou "sem_master" (o Master nao respondeu: falha fechada). Fecha a sessao local uma vez so.
 */
final class EndSupportSession
{
    public function __construct(
        private readonly SupportLinkLookup $links,
        private readonly MasterApiGateway $master,
        private readonly StoreContext $context,
        private readonly RecordAuditEntry $auditoria,
        private readonly RecordSecurityEvent $eventos,
    ) {}

    public function handle(SupportSession $sessao, string $motivo): void
    {
        if ($motivo === 'saiu') {
            $chave = $this->links->key($sessao->storeId);
            if ($chave !== null) {
                $this->master->mutation($chave, 'support.end', ['supportSessionId' => $sessao->masterId]);
            }
        }
        $this->context->run($sessao->storeId, function () use ($sessao, $motivo): void {
            $fechou = DB::table('support_sessions')->where('id', $sessao->localId)->whereNull('ended_at')->update(['ended_at' => now()->format('Y-m-d H:i:sP')]);
            $user = User::query()->where('kind', 'support')->first();
            if ($fechou !== 1 || $user === null) {
                return;
            }
            app(SupportAccess::class)->grant([], $sessao->localId);
            $this->auditoria->handle($user, AuditAction::SupportEnded, $sessao->localId, null, $sessao->adminEmail, [], ['motivo' => $motivo]);
            $this->eventos->handle(DB::connection(), SecurityEventType::SupportSessionEnded, $sessao->storeId, ['support_id' => $sessao->localId, 'reason' => $motivo], SecurityEventSeverity::Info, $user->id);
        });
    }
}
