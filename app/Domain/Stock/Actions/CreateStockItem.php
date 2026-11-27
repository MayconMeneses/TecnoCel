<?php

namespace App\Domain\Stock\Actions;

use App\Domain\Devices\Actions\RememberDeviceModel;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Data\DeviceData;
use App\Domain\Stock\Data\StockInput;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Cadastra um item no estoque com a entrada inicial (D-50). Aparelho e uma unidade (nome = marca, modelo e
 * armazenamento) e nao tem codigo de barras: e identificado pelo IMEI. IMEI ou codigo ja cadastrado na loja e recusado
 * (o aparelho que volta entra no item que ja existe, pela entrada).
 */
class CreateStockItem
{
    public function __construct(private readonly StockLedger $livro) {}

    /**
     * @param  array{kind?: string, name?: string, barcode?: string, quantity?: string, unitCost?: string, salePrice?: string, minQuantity?: string}  $in
     * @param  array{type?: string, brand?: string, model?: string, condition?: string, imei?: string, color?: string, storage?: string}  $aparelho
     */
    public function handle(User $ator, array $in, array $aparelho = []): StockItem
    {
        Gate::forUser($ator)->authorize('create', StockItem::class);
        $erros = [];
        $tipo = SaleKind::tryFrom($in['kind'] ?? '');
        if ($tipo === null) {
            throw ValidationException::withMessages(['kind' => 'Escolha peça, acessório ou aparelho celular.']);
        }
        $device = null;
        if ($tipo === SaleKind::Device) {
            try {
                $device = DeviceData::fromInput($aparelho);
            } catch (ValidationException $e) {
                $erros = array_map(fn (array $m): string => $m[0], $e->errors());
            }
        }
        $nome = $device?->name() ?? trim((string) preg_replace('/\s+/u', ' ', $in['name'] ?? ''));
        if ($device === null && $tipo !== SaleKind::Device && (mb_strlen($nome) < 2 || mb_strlen($nome) > 200)) {
            $erros['name'] = 'Descreva o item com 2 a 200 caracteres.';
        }
        $codigo = $tipo === SaleKind::Device ? null : StockInput::barcode($in['barcode'] ?? '', 'barcode', $erros);
        $qtd = $tipo === SaleKind::Device ? 1 : StockInput::quantity($in['quantity'] ?? '', 'quantity', $erros);
        $custo = StockInput::money($in['unitCost'] ?? '', 'unitCost', $erros, true);
        $preco = StockInput::money($in['salePrice'] ?? '', 'salePrice', $erros, false);
        $minimo = $tipo === SaleKind::Device ? null : StockInput::minimum($in['minQuantity'] ?? '', 'minQuantity', $erros);
        $this->jaCadastrado($codigo, $device?->imei, $erros);
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        try {
            return DB::transaction(function () use ($ator, $tipo, $nome, $codigo, $device, $custo, $preco, $minimo, $qtd): StockItem {
                $item = (new StockItem)->forceFill([
                    'store_id' => $ator->store_id,
                    'kind' => $tipo,
                    'name' => $nome,
                    'barcode' => $codigo,
                    ...($device?->columns() ?? []),
                    'unit_cost' => $custo,
                    'sale_price' => $preco,
                    'min_quantity' => $minimo,
                    'created_by_user_id' => $ator->id,
                ]);
                $item->save();
                if ($device !== null) {
                    app(RememberDeviceModel::class)->handle($device->type, $device->brand, $device->model, $device->storage);
                }
                $this->livro->record($this->livro->lock($item->id), MovementType::Entry, $qtd, $ator, $custo);

                return $item->refresh();
            });
        } catch (QueryException $e) {
            // Corrida: outro cadastro com o mesmo codigo ou IMEI entrou entre a conferencia e a gravacao.
            if ($e->getCode() === '23505') {
                throw ValidationException::withMessages([$device !== null ? 'deviceImei' : 'barcode' => 'Já existe um item com este código na loja.']);
            }
            throw $e;
        }
    }

    /** @param  array<string, string>  $erros */
    private function jaCadastrado(?string $codigo, ?string $imei, array &$erros): void
    {
        if ($codigo !== null && StockItem::query()->where('barcode', $codigo)->exists()) {
            $erros['barcode'] = 'Este código de barras já está em outro item do estoque.';
        }
        if ($imei !== null && StockItem::query()->where('device_imei', $imei)->exists()) {
            $erros['deviceImei'] = 'Este aparelho (IMEI) já está cadastrado no estoque: abra o item e dê entrada nele.';
        }
    }
}
