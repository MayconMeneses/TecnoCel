<?php

namespace App\Domain\Finance\Data;

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Stock\Data\DeviceData;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Validation\ValidationException;

/**
 * Um item vendido fora do estoque (D-42, D-50): peca, acessorio ou aparelho digitado. A mesma regra vale na venda de
 * um item (RecordStoreSale) e na linha avulsa do carrinho (D-74). Aparelho: marca, modelo e estado obrigatorios,
 * quantidade 1, e IMEI de aparelho que esta no estoque e recusado (tem de sair do estoque). As chaves de erro sao as
 * dos campos da tela.
 */
final readonly class LooseSaleLine
{
    private function __construct(
        public SaleKind $kind,
        public string $description,
        public int $quantity,
        public Money $unitPrice,
        public ?Money $unitCost,
        public ?DeviceData $device,
    ) {}

    /**
     * @param  array{type?: string, brand?: string, model?: string, condition?: string, imei?: string, color?: string, storage?: string}  $device
     * @param  array<string, string>  $erros  erros ja achados por quem chama (somados aos daqui)
     */
    public static function fromInput(string $kind, string $description, string $quantity, string $unitPrice, string $unitCost, array $device, StockLedger $livro, array $erros = []): self
    {
        $tipo = SaleKind::tryFrom($kind);
        $aparelho = null;
        if ($tipo === SaleKind::Device) {
            try {
                $aparelho = DeviceData::fromInput($device);
            } catch (ValidationException $e) {
                $erros = [...$erros, ...array_map(fn (array $m): string => $m[0], $e->errors())];
            }
        }
        if ($tipo === null) {
            $erros['kind'] = 'Escolha peça, acessório ou aparelho celular.';
        }
        $descricao = $aparelho?->name() ?? trim((string) preg_replace('/\s+/u', ' ', $description));
        if ($tipo !== SaleKind::Device && (mb_strlen($descricao) < 2 || mb_strlen($descricao) > 200)) {
            $erros['description'] = 'Descreva o item com 2 a 200 caracteres.';
        }
        $qtd = self::quantity($tipo, $quantity, $erros);
        $preco = self::price($unitPrice, $erros);
        $custo = self::cost($unitCost, $erros);
        $noEstoque = $aparelho?->imei === null ? null : StockItem::query()->where('device_imei', $aparelho->imei)->first();
        if ($noEstoque !== null && $livro->balance($noEstoque) > 0) {
            $erros['deviceImei'] = 'Este aparelho está no estoque: escolha-o em "Do estoque" para dar baixa.';
        }
        if ($erros !== [] || $tipo === null || $preco === null || ($tipo === SaleKind::Device && $aparelho === null)) {
            throw ValidationException::withMessages($erros);
        }

        return new self($tipo, $descricao, $qtd, $preco, $custo, $aparelho);
    }

    /** @param  array<string, string>  $erros */
    public static function quantity(?SaleKind $tipo, string $quantity, array &$erros): int
    {
        $qtd = preg_match('/^\d{1,4}$/', trim($quantity)) === 1 ? (int) trim($quantity) : 0;
        if ($tipo === SaleKind::Device && $qtd !== 1) {
            $erros['quantity'] = 'Aparelho é vendido um por vez (quantidade 1).';
        } elseif ($qtd < 1 || $qtd > 1000) {
            $erros['quantity'] = 'Informe a quantidade de 1 a 1000.';
        }

        return $qtd;
    }

    /** @param  array<string, string>  $erros */
    public static function price(string $unitPrice, array &$erros): ?Money
    {
        $preco = MoneyParser::tryParse($unitPrice);
        if ($preco === null || ! $preco->isPositive() || $preco->cents() > RecordStoreSale::MAX_UNIT_CENTS) {
            $erros['unitPrice'] = 'Informe o preço de venda de R$ 0,01 a R$ 100.000,00 (ex.: 49,90).';

            return null;
        }

        return $preco;
    }

    /** @param  array<string, string>  $erros */
    public static function cost(string $unitCost, array &$erros): ?Money
    {
        if (trim($unitCost) === '') {
            return null;
        }
        $custo = MoneyParser::tryParse($unitCost);
        if ($custo === null || $custo->isNegative() || $custo->cents() > RecordStoreSale::MAX_UNIT_CENTS) {
            $erros['unitCost'] = 'Informe o custo de R$ 0,00 a R$ 100.000,00, ou deixe em branco.';

            return null;
        }

        return $custo;
    }

    /** Nome da linha no carrinho e na divida do fiado. */
    public function label(): string
    {
        return $this->description.($this->device?->imei ? ' · IMEI '.$this->device->imei : '');
    }
}
