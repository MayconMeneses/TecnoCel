<?php

namespace App\Domain\Stock\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Data\StockInput;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Muda o que pode mudar no item (D-50): custo, preco de venda, estoque minimo e codigo de barras (este so em peca e
 * acessorio, unico na loja). Tipo, nome e dados do aparelho nao mudam (o banco nem da permissao para isso). O antes e o
 * depois ficam na auditoria (D-55).
 */
class UpdateStockItem
{
    public function __construct(private readonly StockLedger $livro, private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, int $itemId, string $unitCost, string $salePrice, string $minQuantity, string $barcode, ?string $nome = null): StockItem
    {
        try {
            return DB::transaction(function () use ($ator, $itemId, $unitCost, $salePrice, $minQuantity, $barcode, $nome): StockItem {
                $item = $this->livro->lock($itemId);
                Gate::forUser($ator)->authorize('record', $item);
                $erros = [];
                $aparelho = $item->kind === SaleKind::Device;
                $codigo = $aparelho ? null : StockInput::barcode($barcode, 'editBarcode', $erros);
                $dados = [
                    'unit_cost' => StockInput::money($unitCost, 'editCost', $erros, true),
                    'sale_price' => StockInput::money($salePrice, 'editPrice', $erros, false),
                    'min_quantity' => $aparelho ? null : StockInput::minimum($minQuantity, 'editMinimum', $erros),
                    'barcode' => $codigo,
                ];
                // D-117: corrige o nome de peca e acessorio; o de aparelho sai da marca e do modelo.
                if ($nome !== null && ! $aparelho) {
                    $dados['name'] = trim((string) preg_replace('/\s+/u', ' ', $nome));
                    if (mb_strlen($dados['name']) < 2 || mb_strlen($dados['name']) > 200) {
                        $erros['editName'] = 'Descreva o item com 2 a 200 caracteres.';
                    }
                }
                if ($codigo !== null && StockItem::query()->where('barcode', $codigo)->whereKeyNot($item->id)->exists()) {
                    $erros['editBarcode'] = 'Este código de barras já está em outro item do estoque.';
                }
                if ($erros !== []) {
                    throw ValidationException::withMessages($erros);
                }
                $antes = $item->only(AuditAction::StockItemUpdated->valueFields());
                $item->forceFill($dados)->save();
                $this->auditoria->handle($ator, AuditAction::StockItemUpdated, $item->id, $item->public_id, $item->name, $antes, $item->only(AuditAction::StockItemUpdated->valueFields()));

                return $item->refresh();
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                throw ValidationException::withMessages(['editBarcode' => 'Este código de barras já está em outro item do estoque.']);
            }
            throw $e;
        }
    }
}
