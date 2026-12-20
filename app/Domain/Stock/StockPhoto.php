<?php

namespace App\Domain\Stock;

use App\Domain\Stock\Models\StockItem;
use Illuminate\Support\Facades\Storage;

/**
 * Foto do item do estoque (D-89): um JPEG por item no disco de anexos (fora da pasta publica e da sincronizada), com
 * caminho montado so pela loja e pelo public_id do item ja carregado com o escopo da loja (nada vindo do navegador).
 * Sai na lista do estoque, no item e na venda, pela rota protegida estoque.foto.
 */
final class StockPhoto
{
    public const DISK = 'attachments';

    public const MAX_SIDE = 800;

    public const MAX_BYTES = 10 * 1024 * 1024;

    public const MAX_LABEL = '10 MB';

    public static function path(StockItem $item): string
    {
        return 'stock-photos/'.$item->store_id.'/'.$item->public_id.'.jpg';
    }

    public static function bytes(StockItem $item): ?string
    {
        if ($item->photo_version === null || ! Storage::disk(self::DISK)->exists(self::path($item))) {
            return null;
        }
        $bytes = Storage::disk(self::DISK)->get(self::path($item));

        return $bytes === null || $bytes === '' ? null : $bytes;
    }

    /** Endereco da foto com a versao (o navegador guarda por um dia e pede de novo quando a foto muda); nulo = sem foto. */
    public static function url(StockItem $item): ?string
    {
        return $item->photo_version === null ? null : route('estoque.foto', ['item' => $item->public_id, 'v' => $item->photo_version], false);
    }
}
