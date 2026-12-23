<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Data\QuoteDraftData;
use App\Domain\Quotes\Models\QuoteVersion;
use Illuminate\Support\Facades\DB;

/** Enviar direto da tela (D-105): salva o que foi digitado e envia, tudo ou nada. */
final class SaveAndSubmitQuote
{
    public function __construct(private readonly SaveQuoteDraft $salvar, private readonly SubmitQuote $enviar) {}

    public function handle(User $ator, int $orderId, ?int $draftId, QuoteDraftData $dados, int $expectedOrderVersion, string $requestKey): QuoteVersion
    {
        return DB::transaction(fn (): QuoteVersion => $this->enviar->handle(
            $ator, $this->salvar->handle($ator, $orderId, $draftId, $dados)->id, $expectedOrderVersion, $requestKey,
        ));
    }
}
