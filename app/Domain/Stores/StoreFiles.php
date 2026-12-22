<?php

namespace App\Domain\Stores;

use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\Settings\StoreLogo;
use App\Domain\Settings\StorePix;
use App\Domain\Stock\StockPhoto;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Arquivos de uma loja no disco: fotos das OS, fotos do estoque, logo e imagem do Pix. */
class StoreFiles
{
    /** Falso se algo nao pode ser apagado (o erro vai para o log); a loja no banco ja nao existe. */
    public function deleteAll(int $storeId): bool
    {
        try {
            $ok = Storage::disk(UploadServiceOrderAttachment::DISK)->deleteDirectory("stores/{$storeId}");
            $ok = Storage::disk(StockPhoto::DISK)->deleteDirectory("stock-photos/{$storeId}") && $ok;
            $ok = Storage::disk(StoreLogo::DISK)->delete(StoreLogo::path($storeId)) && $ok;

            return Storage::disk(StorePix::DISK)->delete(StorePix::imagePath($storeId)) && $ok;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
