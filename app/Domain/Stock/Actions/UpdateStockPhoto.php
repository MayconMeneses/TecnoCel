<?php

namespace App\Domain\Stock\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Attachments\ReprocessImage;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockPhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Poe, troca ou tira a foto de um item do estoque (D-89): quem cadastra e da entrada (administrador e atendente,
 * stock.record). A imagem passa pela mesma validacao e recodificacao das fotos da OS (tipo real, sem EXIF nem bytes
 * alheios), com ate 10 MB, e e reduzida a 800 px no maior lado. Fica na auditoria so com o fato e um resumo do arquivo.
 */
class UpdateStockPhoto
{
    public function __construct(private readonly ReprocessImage $reprocessar, private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, int $itemId, string $caminhoTemporario): void
    {
        $item = $this->autorizar($ator, $itemId);
        if ((int) @filesize($caminhoTemporario) > StockPhoto::MAX_BYTES) {
            throw ValidationException::withMessages(['photo' => 'A foto deve ter até '.StockPhoto::MAX_LABEL.'.']);
        }
        $bytes = $this->reduzir($this->reprocessar->handle($caminhoTemporario)->bytes);
        $versao = substr(hash('sha256', $bytes), 0, 12);

        DB::transaction(function () use ($ator, $item, $bytes, $versao): void {
            $antes = $item->photo_version === null ? 'sem foto' : 'imagem '.$item->photo_version;
            $item->forceFill(['photo_version' => $versao])->save();
            Storage::disk(StockPhoto::DISK)->put(StockPhoto::path($item), $bytes);
            $this->auditoria->handle($ator, AuditAction::StockPhotoChanged, $item->id, $item->public_id, $item->name, ['photo' => $antes], ['photo' => 'imagem '.$versao]);
        });
    }

    public function remove(User $ator, int $itemId): void
    {
        $item = $this->autorizar($ator, $itemId);
        if ($item->photo_version === null) {
            return;
        }
        DB::transaction(function () use ($ator, $item): void {
            $antes = 'imagem '.$item->photo_version;
            $item->forceFill(['photo_version' => null])->save();
            Storage::disk(StockPhoto::DISK)->delete(StockPhoto::path($item));
            $this->auditoria->handle($ator, AuditAction::StockPhotoChanged, $item->id, $item->public_id, $item->name, ['photo' => $antes], ['photo' => 'removida']);
        });
    }

    private function reduzir(string $bytes): string
    {
        $img = @imagecreatefromstring($bytes);
        if ($img === false) {
            throw ValidationException::withMessages(['photo' => 'Não foi possível ler a imagem. Escolha outro arquivo.']);
        }
        $maior = max(imagesx($img), imagesy($img));
        if ($maior <= StockPhoto::MAX_SIDE) {
            return $bytes;
        }
        $menor = imagescale($img, max(1, intdiv(imagesx($img) * StockPhoto::MAX_SIDE, $maior)));
        ob_start();
        imagejpeg($menor === false ? $img : $menor, null, 85);

        return (string) ob_get_clean();
    }

    /** Item da loja da sessao (outra loja: 404 pelo escopo) e permissao de registrar no estoque. */
    private function autorizar(User $ator, int $itemId): StockItem
    {
        $item = StockItem::query()->findOrFail($itemId);
        Gate::forUser($ator)->authorize('record', $item);

        return $item;
    }
}
