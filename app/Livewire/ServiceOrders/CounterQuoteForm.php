<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Quotes\Data\CounterQuoteData;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

/**
 * Campos do orcamento lancado na abertura da OS (D-39). So guarda o que a tela digitou e traduz os erros do dominio
 * para o nome do campo; a validacao e as regras ficam em CounterQuoteData e nas Actions.
 */
final class CounterQuoteForm extends Form
{
    public bool $enabled = false;

    public string $technicianId = '';

    public string $laborDescription = '';

    public string $laborPrice = '';

    public string $partDescription = '';

    public string $partPrice = '';

    public bool $approvedNow = false;

    public string $approvedByName = '';

    public string $partAvailability = 'available';

    /** Nulo quando o orcamento nao foi pedido; erro de validacao volta com o nome do campo da tela. */
    public function toData(): ?CounterQuoteData
    {
        if (! $this->enabled) {
            return null;
        }
        try {
            return CounterQuoteData::fromInput($this->technicianId, $this->laborDescription, $this->laborPrice, $this->partDescription,
                $this->partPrice, $this->approvedNow, $this->approvedByName, $this->partAvailability);
        } catch (ValidationException $e) {
            $campos = [
                'items.0.description' => 'quote.laborDescription', 'items.0.unitPrice' => 'quote.laborPrice',
                'items.1.description' => 'quote.partDescription', 'items.1.unitPrice' => 'quote.partPrice',
            ];
            $erros = [];
            foreach ($e->errors() as $chave => $mensagens) {
                $erros[$campos[$chave] ?? $chave] = $mensagens[0];
            }
            throw ValidationException::withMessages($erros);
        }
    }
}
