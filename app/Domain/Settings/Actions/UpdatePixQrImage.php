<?php

namespace App\Domain\Settings\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Attachments\AttachmentLimits;
use App\Domain\Settings\StorePix;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Imagem do QR Code do Pix enviada pela loja (D-67), reserva para quando nao ha chave cadastrada. Aceita JPEG, PNG ou
 * WebP de ate 25 MB (o limite alto pedido, o mesmo das fotos da OS, D-40), le os pixels de novo e grava um PNG sem
 * metadados de no maximo 1600 px (o QR continua nitido e o arquivo fica leve). Na auditoria: enviado ou removido.
 */
final class UpdatePixQrImage
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, string $caminho): void
    {
        self::autorizar($ator);
        $info = @getimagesize($caminho);
        $tamanho = @filesize($caminho);
        if ($tamanho === false || $tamanho > AttachmentLimits::MAX_BYTES || $info === false
            || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] > AttachmentLimits::MAX_SIDE || $info[1] > AttachmentLimits::MAX_SIDE) {
            throw ValidationException::withMessages(['pixImage' => 'Envie a imagem do QR em JPEG, PNG ou WebP, de até '.AttachmentLimits::MAX_LABEL.'.']);
        }
        $img = @imagecreatefromstring((string) file_get_contents($caminho));
        if ($img === false) {
            throw ValidationException::withMessages(['pixImage' => 'Não foi possível ler a imagem. Envie outra foto do QR.']);
        }
        $lado = max(imagesx($img), imagesy($img));
        if ($lado > StorePix::MAX_SIDE) {
            $menor = imagescale($img, max(1, intdiv(imagesx($img) * StorePix::MAX_SIDE, $lado)), max(1, intdiv(imagesy($img) * StorePix::MAX_SIDE, $lado)));
            $img = $menor === false ? $img : $menor;
        }
        ob_start();
        imagepng($img, null, 9);
        $png = (string) ob_get_clean();
        DB::transaction(function () use ($ator, $png): void {
            Storage::disk(StorePix::DISK)->put(StorePix::imagePath($ator->store_id), $png);
            $this->auditoria->handle($ator, AuditAction::PixSettingsChanged, null, null, null, ['pix_qr' => 'sem imagem'], ['pix_qr' => 'imagem enviada']);
        });
    }

    public function remove(User $ator): void
    {
        self::autorizar($ator);
        DB::transaction(function () use ($ator): void {
            Storage::disk(StorePix::DISK)->delete(StorePix::imagePath($ator->store_id));
            $this->auditoria->handle($ator, AuditAction::PixSettingsChanged, null, null, null, ['pix_qr' => 'imagem enviada'], ['pix_qr' => 'sem imagem']);
        });
    }

    private static function autorizar(User $ator): void
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar o Pix da loja.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
    }
}
