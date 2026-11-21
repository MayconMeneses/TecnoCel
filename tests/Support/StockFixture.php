<?php

namespace Tests\Support;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Imei;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Domain\Stock\Barcode;
use App\Domain\Stock\Models\StockItem;

/**
 * Apoio dos testes de estoque (D-50). O banco de teste guarda linhas de outras execucoes e o IMEI e o codigo de barras
 * sao unicos na loja: cada chamada gera um IMEI e um EAN-13 novos e validos.
 */
final class StockFixture
{
    public static function imei(): string
    {
        $corpo = (string) random_int(10000000000000, 99999999999999);
        for ($d = 0; $d <= 9; $d++) {
            if (Imei::passesLuhn($corpo.$d)) {
                return $corpo.$d;
            }
        }

        return self::imei();
    }

    public static function ean13(): string
    {
        $corpo = '0'.random_int(10000000000, 99999999999);   // zero a esquerda de proposito
        for ($d = 0; $d <= 9; $d++) {
            if (Barcode::gtinValido($corpo.$d)) {
                return $corpo.$d;
            }
        }

        return self::ean13();
    }

    /** Peca ou acessorio com saldo inicial. */
    public static function item(User $ator, int $qtd = 5, string $kind = 'accessory', ?string $barcode = null, string $preco = '50,00', string $custo = '20,00', string $minimo = ''): StockItem
    {
        return RlsFixture::em($ator->store_id, fn () => app(CreateStockItem::class)->handle($ator, [
            'kind' => $kind, 'name' => 'Item de teste '.bin2hex(random_bytes(3)), 'barcode' => $barcode ?? '', 'quantity' => (string) $qtd,
            'unitCost' => $custo, 'salePrice' => $preco, 'minQuantity' => $minimo,
        ]));
    }

    /** Aparelho (uma unidade) com IMEI novo. */
    public static function aparelho(User $ator, ?string $imei = null): StockItem
    {
        return RlsFixture::em($ator->store_id, fn () => app(CreateStockItem::class)->handle($ator, ['kind' => 'device', 'unitCost' => '900,00', 'salePrice' => '1.500,00'], [
            'brand' => 'Samsung', 'model' => 'Galaxy A15', 'condition' => 'used', 'imei' => $imei ?? self::imei(), 'storage' => '128 GB',
        ]));
    }

    public static function saldo(StockItem $item): int
    {
        return RlsFixture::em($item->store_id, fn () => (int) StockItem::query()->findOrFail($item->id)->movements()->sum('quantity_delta'));
    }
}
