<?php

namespace App\Domain\Settings;

use Illuminate\Support\Facades\Storage;

/**
 * Logotipo da loja (D-57): um JPEG por loja no disco de anexos (fora da pasta publica e da sincronizada), com caminho
 * montado so pelo store_id da sessao (nada vindo do navegador). Lido como data URI para o termo de garantia e para a
 * previa na tela (img-src aceita data:).
 */
final class StoreLogo
{
    public const DISK = 'attachments';

    public const MAX_SIDE = 600;

    public static function path(int $storeId): string
    {
        return 'store-logos/'.$storeId.'.jpg';
    }

    public static function exists(int $storeId): bool
    {
        return Storage::disk(self::DISK)->exists(self::path($storeId));
    }

    public static function dataUri(int $storeId): ?string
    {
        if (! self::exists($storeId)) {
            return null;
        }
        $bytes = Storage::disk(self::DISK)->get(self::path($storeId));

        return $bytes === null || $bytes === '' ? null : 'data:image/jpeg;base64,'.base64_encode($bytes);
    }
}
