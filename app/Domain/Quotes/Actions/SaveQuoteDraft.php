<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Data\QuoteDraftData;
use App\Domain\Quotes\Models\QuoteVersion;
use Illuminate\Support\Facades\DB;

/**
 * Salva o que esta na tela do orcamento (D-105): sem rascunho ainda, cria e preenche na mesma transacao. Assim abrir a
 * tela nao grava nada, e uma falha no meio nao deixa rascunho vazio para tras.
 */
final class SaveQuoteDraft
{
    public function __construct(private readonly CreateQuoteDraft $criar, private readonly UpdateQuoteDraft $atualizar) {}

    public function handle(User $ator, int $orderId, ?int $draftId, QuoteDraftData $dados): QuoteVersion
    {
        return DB::transaction(fn (): QuoteVersion => $this->atualizar->handle($ator, $draftId ?? $this->criar->handle($ator, $orderId)->id, $dados));
    }
}
