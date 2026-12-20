<?php

namespace App\Domain\Settings;

use App\Domain\Finance\Pix\PixBrCode;
use App\Domain\Finance\Pix\PixKey;
use App\Domain\Finance\Pix\PixQrImage;
use App\Domain\Settings\Models\StoreSettings;
use App\Support\Money\Money;
use Illuminate\Support\Facades\Storage;

/**
 * Pix da loja (D-67): chave, nome e cidade do recebedor guardados nos dados da loja e a imagem do QR de reserva enviada
 * pela loja (PNG no disco de anexos, caminho so pelo store_id da sessao). Com a chave, cada venda ganha o QR com o valor;
 * sem a chave, a tela mostra a imagem de reserva (o cliente digita o valor).
 */
final class StorePix
{
    public const DISK = StoreLogo::DISK;

    public const MAX_SIDE = 1600;

    public static function imagePath(int $storeId): string
    {
        return 'store-pix/'.$storeId.'.png';
    }

    public static function hasImage(int $storeId): bool
    {
        return Storage::disk(self::DISK)->exists(self::imagePath($storeId));
    }

    public static function imageDataUri(int $storeId): ?string
    {
        if (! self::hasImage($storeId)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) Storage::disk(self::DISK)->get(self::imagePath($storeId)));
    }

    /** Ha chave gravada, mas fora do formato do Pix (precisa escolher o tipo e salvar de novo). */
    public static function hasInvalidKey(): bool
    {
        $chave = StoreSettings::query()->value('pix_key');

        return is_string($chave) && $chave !== '' && ! PixKey::isValid($chave);
    }

    /**
     * O que a tela de pagamento mostra no Pix: QR com o valor (quando ha chave) ou a imagem de reserva.
     *
     * @return array{copyPaste: ?string, qr: string, key: ?string, name: ?string}|null
     */
    public static function forPayment(int $storeId, Money $valor): ?array
    {
        $s = StoreSettings::query()->first();
        // Chave fora do formato do Pix (gravada antes da conferencia) geraria um QR que o banco recusa: usa a reserva.
        if ($s !== null && is_string($s->pix_key) && PixKey::isValid($s->pix_key) && is_string($s->pix_merchant_name) && is_string($s->pix_merchant_city)) {
            $codigo = PixBrCode::build($s->pix_key, $s->pix_merchant_name, $s->pix_merchant_city, $valor);

            return ['copyPaste' => $codigo, 'qr' => PixQrImage::dataUri($codigo), 'key' => $s->pix_key, 'name' => $s->pix_merchant_name];
        }
        $imagem = self::imageDataUri($storeId);

        return $imagem === null ? null : ['copyPaste' => null, 'qr' => $imagem, 'key' => null, 'name' => null];
    }
}
