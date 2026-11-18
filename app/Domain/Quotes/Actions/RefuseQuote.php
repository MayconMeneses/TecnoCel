<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Recusar orcamento (OS-015, D-02, D-14): um clique, sem formulario; grava so quem recusou e quando. O motor leva a OS
 * a pronto_para_retirada com resultado "sem conserto". Versao recusada nao entra em valor faturado (Fase 3).
 */
final class RefuseQuote
{
    public function __construct(private readonly TransitionServiceOrder $motor) {}

    public function handle(User $ator, int $versionId, int $expectedOrderVersion, ?string $requestKey = null): QuoteVersion
    {
        return DB::transaction(function () use ($ator, $versionId, $expectedOrderVersion, $requestKey): QuoteVersion {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail(QuoteVersion::query()->findOrFail($versionId)->service_order_id);
            $versao = QuoteVersion::query()->lockForUpdate()->findOrFail($versionId);
            Gate::forUser($ator)->authorize('view', $os);
            Gate::forUser($ator)->authorize('decide', $versao);

            if ($versao->status === QuoteStatus::Refused && $requestKey !== null && $this->jaProcessada($os, $requestKey)) {
                return $versao;
            }
            if ($versao->status !== QuoteStatus::Sent) {
                throw ValidationException::withMessages(['quote' => 'Só o orçamento enviado e vigente pode ser recusado.']);
            }

            $this->motor->handle($ator, $os->id, ServiceOrderTransition::RefuseQuote, new TransitionRequest($expectedOrderVersion, null, $requestKey));
            $versao->forceFill([
                'status' => QuoteStatus::Refused,
                'decision' => 'refused',
                'decided_at' => Carbon::now(),
                'decided_by_user_id' => $ator->id,
            ])->save();

            return $versao->refresh();
        });
    }

    private function jaProcessada(ServiceOrder $os, string $chave): bool
    {
        return ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('request_key', $chave)
            ->where('action', ServiceOrderTransition::RefuseQuote->value)->exists();
    }
}
