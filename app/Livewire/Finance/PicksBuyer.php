<?php

namespace App\Livewire\Finance;

use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Escolha do cliente comprador na venda (D-56): pesquisa no cadastro da loja e guarda so o public_id; a Action confere
 * a loja e se o cliente nao foi excluido. Usado na venda de aparelho e no carrinho.
 */
trait PicksBuyer
{
    public string $buyerSearch = '';

    public string $buyer = '';

    public string $buyerName = '';

    public function pickBuyer(string $publicId): void
    {
        $cliente = ! Str::isUuid($publicId) ? null : Customer::query()->where('public_id', $publicId)->whereNull('anonymized_at')->first();
        if ($cliente !== null) {
            $this->buyer = $cliente->public_id;
            $this->buyerName = $cliente->name.' · '.$cliente->phone;
            $this->buyerSearch = '';
            $this->resetErrorBag('customer');
        }
    }

    public function clearBuyer(): void
    {
        $this->reset('buyer', 'buyerName', 'buyerSearch');
    }

    /** @return Collection<int, Customer> ate 6 clientes para a pesquisa digitada */
    private function buyerOptions(User $ator): Collection
    {
        if ($this->buyer !== '' || mb_strlen(trim($this->buyerSearch)) < 2) {
            return collect();
        }

        return collect(app(SearchCustomers::class)->handle($ator, $this->buyerSearch, 6)->items());
    }
}
