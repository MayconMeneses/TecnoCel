<?php

namespace App\Livewire\Credit;

use App\Domain\Credit\Actions\ReverseDebtReceipt;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/** Estorno de um recebimento de fiado na aba Fiado (D-78): so interface; a Action reautoriza e confere a loja. */
trait ReversesReceipts
{
    #[Locked]
    public string $reversing = '';

    public string $reversalReason = '';

    public function startReversal(string $receiptId): void
    {
        $this->cancel();
        $this->reversing = Str::isUuid($receiptId) ? $receiptId : '';
    }

    public function reverse(ReverseDebtReceipt $estornar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        try {
            $e = $estornar->handle($this->ator(), $this->reversing, $this->reversalReason);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('fiado.index'));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->feedback = 'Recebimento de '.$e->receipt->amount->format().' estornado. O valor voltou para o fiado.';
        $this->cancel();
    }
}
