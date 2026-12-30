<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Data\SaleDiscount;
use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Identity\Models\User;
use App\Domain\Printing\QueuePrint;
use Illuminate\Support\Facades\DB;

/** Fecha o carrinho e poe o comprovante na fila da impressora (D-114), na mesma transacao: sem venda gravada, sem papel. */
final class CloseSale
{
    public function __construct(private readonly CheckoutCart $fechar) {}

    /** @param list<array{item?: string, quantity: string, price: string, kind?: string, description?: string, cost?: string, device?: array<string, string>}> $linhas */
    public function handle(User $ator, array $linhas, string $method, string $requestKey, string $customer, PaymentChoice $pagamento, SaleDiscount $desconto = new SaleDiscount): StoreCheckout
    {
        return DB::transaction(function () use ($ator, $linhas, $method, $requestKey, $customer, $pagamento, $desconto): StoreCheckout {
            $f = $this->fechar->handle($ator, $linhas, $method, $requestKey, $customer, $pagamento, $desconto);
            QueuePrint::saleReceipt($f, $ator->id);

            return $f;
        });
    }
}
