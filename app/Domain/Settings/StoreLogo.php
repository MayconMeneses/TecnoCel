<?php

namespace App\Domain\Settings;

use Illuminate\Support\Facades\Storage;

/**
 * Logotipo da loja (D-57): um JPEG por loja no disco de anexos (fora da pasta publica e da sincronizada), com caminho
 * montado so pelo store_id da sessao (nada vindo do navegador). Lido como data URI para o termo de garantia e para a
 * previa na tela (img-src aceita data:).
 * D-62: enquanto a loja nao envia o dela, o termo usa a logo do sistema (resources/brand/logo-termo.jpg, gerada uma vez
 * da marca em public/brand pelo mesmo tratamento do envio); o logotipo enviado pela loja substitui no cabecalho e na
 * marca d'agua.
 */
final class StoreLogo
{
    public const DISK = 'attachments';

    public const MAX_SIDE = 600;

    public const DEFAULT_TERM_LOGO = 'brand/logo-termo.jpg';

    public static function path(int $storeId): string
    {
        return 'store-logos/'.$storeId.'.jpg';
    }

    public static function exists(int $storeId): bool
    {
        return Storage::disk(self::DISK)->exists(self::path($storeId));
    }

    /** So o logotipo enviado pela loja (previa em "Dados da loja"). */
    public static function dataUri(int $storeId): ?string
    {
        $bytes = self::storeBytes($storeId);

        return $bytes === null ? null : self::uri($bytes);
    }

    /** JPEG que vai no termo: o da loja ou, sem ele, a logo do sistema. */
    public static function termBytes(int $storeId): ?string
    {
        $padrao = resource_path(self::DEFAULT_TERM_LOGO);

        return self::storeBytes($storeId) ?? (is_file($padrao) ? (string) file_get_contents($padrao) : null);
    }

    public static function termDataUri(int $storeId): ?string
    {
        $bytes = self::termBytes($storeId);

        return $bytes === null || $bytes === '' ? null : self::uri($bytes);
    }

    /** So o logotipo enviado pela loja, em bytes (barra do topo, D-87). */
    public static function bytes(int $storeId): ?string
    {
        return self::storeBytes($storeId);
    }

    /** Muda quando o logotipo muda (data e tamanho do arquivo, sem le-lo): vai no endereco da barra, para o navegador nao mostrar o antigo. */
    public static function version(int $storeId): ?string
    {
        if (! self::exists($storeId)) {
            return null;
        }
        $disco = Storage::disk(self::DISK);

        return substr(hash('sha256', $disco->lastModified(self::path($storeId)).':'.$disco->size(self::path($storeId))), 0, 12);
    }

    private static function storeBytes(int $storeId): ?string
    {
        if (! self::exists($storeId)) {
            return null;
        }
        $bytes = Storage::disk(self::DISK)->get(self::path($storeId));

        return $bytes === null || $bytes === '' ? null : $bytes;
    }

    private static function uri(string $bytes): string
    {
        return 'data:image/jpeg;base64,'.base64_encode($bytes);
    }
}
