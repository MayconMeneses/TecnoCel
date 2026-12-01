<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use App\Domain\ServiceOrders\Attachments\AttachmentLimits;
use App\Domain\ServiceOrders\Attachments\ReprocessImage;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Anexa uma foto a OS (OS-007, SEC-014, SEC-015): autoriza por Policy, trava a OS (limite de fotos sem corrida),
 * recodifica a imagem, grava criptografada (AttachmentCipher) no disco privado com nome sorteado stores/{store_id}/os/{os_id}/{uuid}.jpg (o nome
 * original nunca chega aqui), insere os metadados e o evento attachment_added. Falha apos gravar o arquivo apaga o arquivo.
 */
final class UploadServiceOrderAttachment
{
    public const DISK = 'attachments';

    public function __construct(private readonly ReprocessImage $imagem) {}

    public function handle(User $ator, int $orderId, string $caminhoTemporario): ServiceOrderAttachment
    {
        return DB::transaction(function () use ($ator, $orderId, $caminhoTemporario): ServiceOrderAttachment {
            // 404 para OS de outra loja: escopo global e RLS escondem a linha.
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('create', [ServiceOrderAttachment::class, $os]);

            if ($os->status === ServiceOrderStatus::Cancelled) {
                throw ValidationException::withMessages(['photo' => 'Esta ordem de serviço foi cancelada e não aceita novas fotos.']);
            }
            $ativas = ServiceOrderAttachment::query()->where('service_order_id', $os->id)->whereNull('deleted_at')->count();
            if ($ativas >= AttachmentLimits::MAX_PER_ORDER) {
                throw ValidationException::withMessages(['photo' => 'Esta ordem de serviço já tem '.AttachmentLimits::MAX_PER_ORDER.' fotos. Remova uma para anexar outra.']);
            }

            $foto = $this->imagem->handle($caminhoTemporario);
            $chave = sprintf('stores/%d/os/%d/%s.jpg', $os->store_id, $os->id, Str::uuid());
            $disco = Storage::disk(self::DISK);
            if (! $disco->put($chave, AttachmentCipher::seal($foto->bytes))) {
                throw ValidationException::withMessages(['photo' => 'Não foi possível guardar a foto. Tente de novo.']);
            }

            try {
                $anexo = (new ServiceOrderAttachment)->forceFill([
                    'store_id' => $os->store_id,
                    'service_order_id' => $os->id,
                    'kind' => $this->tipo($os->status),
                    'storage_key' => $chave,
                    'mime_type' => 'image/jpeg',
                    'size_bytes' => $foto->size(),
                    'width' => $foto->width,
                    'height' => $foto->height,
                    'sha256' => $foto->sha256,
                    'uploaded_by_user_id' => $ator->id,
                ]);
                $anexo->save();
                $anexo->refresh();

                (new ServiceOrderEvent)->forceFill([
                    'store_id' => $os->store_id,
                    'service_order_id' => $os->id,
                    'type' => ServiceOrderEventType::AttachmentAdded,
                    'actor_user_id' => $ator->id,
                    'occurred_at' => Carbon::now(),
                    'payload' => json_encode(['attachment_id' => $anexo->id, 'kind' => $anexo->kind], JSON_THROW_ON_ERROR),
                ])->save();
            } catch (Throwable $e) {
                $disco->delete($chave);
                throw $e;
            }

            return $anexo;
        });
    }

    /** Tipo pela fase da OS: recebimento, execucao ou entrega. */
    private function tipo(ServiceOrderStatus $status): string
    {
        return match ($status) {
            ServiceOrderStatus::Received => 'intake',
            ServiceOrderStatus::ReadyForPickup, ServiceOrderStatus::Delivered => 'delivery',
            default => 'execution',
        };
    }
}
