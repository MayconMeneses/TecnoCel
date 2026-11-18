<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Aprovar orcamento (OS-014, D-05): o funcionario registra canal, quem aprovou (nome do cliente) e se a peca esta
 * disponivel. A decisao e gravada na versao enviada (uma unica vez, garantido pelo banco) e o motor de estados move a
 * OS na mesma transacao. A mesma chave de operacao repetida devolve a versao ja aprovada (duplo clique).
 */
final class ApproveQuote
{
    public function __construct(private readonly TransitionServiceOrder $motor) {}

    public function handle(User $ator, int $versionId, QuoteDecisionChannel $canal, string $aprovadoPor, ApprovalPart $peca, int $expectedOrderVersion, ?string $requestKey = null): QuoteVersion
    {
        $nome = trim($aprovadoPor);
        if ($nome === '' || mb_strlen($nome) > 120) {
            throw ValidationException::withMessages(['approvedByName' => 'Informe quem aprovou (até 120 caracteres).']);
        }

        return DB::transaction(function () use ($ator, $versionId, $canal, $nome, $peca, $expectedOrderVersion, $requestKey): QuoteVersion {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail(QuoteVersion::query()->findOrFail($versionId)->service_order_id);
            $versao = QuoteVersion::query()->lockForUpdate()->findOrFail($versionId);
            Gate::forUser($ator)->authorize('view', $os);
            Gate::forUser($ator)->authorize('decide', $versao);

            if ($versao->status === QuoteStatus::Approved && $requestKey !== null && $this->jaProcessada($os, $requestKey, $peca)) {
                return $versao;
            }
            if ($versao->status !== QuoteStatus::Sent) {
                throw ValidationException::withMessages(['quote' => 'Só o orçamento enviado e vigente pode ser aprovado.']);
            }

            // Motor primeiro: valida permissao, estado e versao da OS (409) antes de gravar a decisao.
            $this->motor->handle($ator, $os->id, $peca->transition(), new TransitionRequest($expectedOrderVersion, null, $requestKey));
            $versao->forceFill([
                'status' => QuoteStatus::Approved,
                'decision' => 'approved',
                'decided_at' => Carbon::now(),
                'decided_by_user_id' => $ator->id,
                'decision_channel' => $canal->value,
                'approved_by_name' => $nome,
            ])->save();

            return $versao->refresh();
        });
    }

    private function jaProcessada(ServiceOrder $os, string $chave, ApprovalPart $peca): bool
    {
        return ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('request_key', $chave)
            ->where('action', $peca->transition()->value)->exists();
    }
}
