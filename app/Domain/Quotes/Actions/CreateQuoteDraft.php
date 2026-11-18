<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Abre o rascunho do orcamento (OS-012). So com a OS em diagnostico e sem outra versao aberta (rascunho ou enviada). */
final class CreateQuoteDraft
{
    public function __construct(private readonly InsertQuoteDraft $inserir) {}

    public function handle(User $ator, int $orderId): QuoteVersion
    {
        return DB::transaction(function () use ($ator, $orderId): QuoteVersion {
            // 404 para OS de outra loja: escopo global e RLS escondem a linha.
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('view', $os);
            Gate::forUser($ator)->authorize('create', [QuoteVersion::class, $os]);

            if ($os->status !== ServiceOrderStatus::InDiagnosis) {
                throw ValidationException::withMessages(['quote' => 'O orçamento só pode ser iniciado com a ordem em diagnóstico.']);
            }
            $aberta = QuoteVersion::query()->where('service_order_id', $os->id)
                ->whereIn('status', [QuoteStatus::Draft->value, QuoteStatus::Sent->value])->exists();
            if ($aberta) {
                throw ValidationException::withMessages(['quote' => 'Esta ordem já tem um orçamento em aberto.']);
            }

            return $this->inserir->handle($ator, $os);
        });
    }
}
