<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Intake\SignatureImage;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderSignature;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Guarda a assinatura do cliente no comprovante de entrada (D-101). Uma por OS e so com o aparelho na loja; depois de
 * gravada nao muda. Quem colheu e a hora vem da sessao e do relogio do servidor. A OS travada evita duas ao mesmo tempo.
 */
final class SignIntakeReceipt
{
    public function handle(User $ator, int $orderId, string $signerName, string $signature): ServiceOrderSignature
    {
        return DB::transaction(function () use ($ator, $orderId, $signerName, $signature): ServiceOrderSignature {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('intakeReceipt', $os);
            if (in_array($os->status, [ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled], true)) {
                throw ValidationException::withMessages(['signature' => 'Esta ordem já foi encerrada: o comprovante de entrada só é assinado com o aparelho na loja.']);
            }
            if (ServiceOrderSignature::query()->where('service_order_id', $os->id)->exists()) {
                throw ValidationException::withMessages(['signature' => 'O comprovante desta ordem já foi assinado.']);
            }
            $nome = trim((string) preg_replace('/\s+/u', ' ', $signerName));
            if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120) {
                throw ValidationException::withMessages(['signerName' => 'Informe o nome de quem assina (2 a 120 caracteres).']);
            }
            $png = SignatureImage::fromDataUri($signature);
            $linha = (new ServiceOrderSignature)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'signer_name' => $nome,
                'signature_sealed' => AttachmentCipher::seal($png),
                'signature_sha256' => hash('sha256', $png),
                'recorded_by_user_id' => $ator->id,
                'signed_at' => Carbon::now(),
            ]);
            $linha->save();

            return $linha->refresh();
        });
    }
}
