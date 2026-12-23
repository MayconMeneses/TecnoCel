<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Retention\PhotoRetention;
use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use App\Domain\ServiceOrders\Models\ServiceOrderSignature;
use App\Support\Tenancy\StoreContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Eliminacao automatica dos dados vencidos de UMA loja (D-46, politica da D-44). Duas etapas, cada uma no contexto da
 * loja e na sua transacao:
 * 1. marca as fotos vencidas (PhotoRetention) como removidas pelo sistema, com o motivo fixo, e apaga o conteudo das
 *    mensagens de WhatsApp em estado final com mais de 90 dias;
 * 2. depois do commit da etapa 1, apaga do disco o arquivo das fotos removidas (pelo sistema, ou a mao ha mais de 30
 *    dias) e marca file_purged_at. Repetir nao muda nada (idempotente).
 * Com $dryRun so conta. Grava um evento retention_purged por loja e execucao, so com as contagens (LGPD art. 37).
 *
 * 3. apaga a senha de desbloqueio guardada (D-70) das OS entregues com o prazo vencido, o mesmo das fotos (decisao do
 *    dono de 2026-11-29: senha e fotos ate o fim da garantia);
 * 4. apaga o nome e a imagem da assinatura do comprovante de entrada (D-101), no mesmo prazo das fotos.
 *
 * @phpstan-type Contagem array{photos: int, files: int, messages: int, unlocks: int, signatures: int}
 */
final class PurgeExpiredData
{
    public const MOTIVO = 'retencao_automatica';

    public const DIAS_MENSAGENS = 90;

    public const DIAS_ARQUIVO_REMOVIDO_A_MAO = 30;

    private const FINAIS = ['sent', 'delivered', 'read', 'failed', 'cancelled'];

    public function __construct(private readonly StoreContext $contexto, private readonly RecordSecurityEvent $eventos) {}

    /** @return Contagem */
    public function handle(int $storeId, CarbonImmutable $agora, bool $dryRun = false): array
    {
        [$fotos, $mensagens] = $this->contexto->run($storeId, fn (): array => [$this->fotos($agora, $dryRun), $this->mensagens($agora, $dryRun)]);
        $arquivos = $this->contexto->run($storeId, fn (): int => $this->arquivos($agora, $dryRun));
        $senhas = $this->contexto->run($storeId, fn (): int => $this->senhas($agora, $dryRun));
        $assinaturas = $this->contexto->run($storeId, fn (): int => $this->assinaturas($agora, $dryRun));
        $contagem = ['photos' => $fotos, 'files' => $arquivos, 'messages' => $mensagens, 'unlocks' => $senhas, 'signatures' => $assinaturas];
        if (! $dryRun && array_sum($contagem) > 0) {
            $this->contexto->run($storeId, fn () => $this->eventos->handle(DB::connection(), SecurityEventType::RetentionPurged, $storeId, $contagem));
        }

        return $contagem;
    }

    /** Senhas de desbloqueio de OS entregues com a garantia vencida; a cancelada ja perdeu a senha pelo gatilho. */
    private function senhas(CarbonImmutable $agora, bool $dryRun): int
    {
        $comSenha = DB::table('service_order_unlock_secrets')->select('service_order_id');
        $total = 0;
        foreach (ServiceOrder::query()->where('status', ServiceOrderStatus::Delivered->value)->whereIn('id', $comSenha)->get() as $os) {
            $ate = PhotoRetention::keepUntil($os);
            if ($ate === null || $agora->lessThanOrEqualTo($ate)) {
                continue;
            }
            $total++;
            if (! $dryRun) {
                DB::table('service_order_unlock_secrets')->where('store_id', $os->store_id)->where('service_order_id', $os->id)->delete();
            }
        }

        return $total;
    }

    private function assinaturas(CarbonImmutable $agora, bool $dryRun): int
    {
        $total = 0;
        $guardadas = ServiceOrderSignature::query()->select('service_order_id')->whereNull('purged_at');
        foreach (ServiceOrder::query()->whereIn('status', [ServiceOrderStatus::Delivered->value, ServiceOrderStatus::Cancelled->value])->whereIn('id', $guardadas)->get() as $os) {
            $ate = PhotoRetention::keepUntil($os);
            if ($ate === null || $agora->lessThanOrEqualTo($ate)) {
                continue;
            }
            $total++;
            if (! $dryRun) {
                ServiceOrderSignature::query()->where('service_order_id', $os->id)->whereNull('purged_at')
                    ->update(['signer_name' => null, 'signature_sealed' => null, 'purged_at' => $agora->format('Y-m-d H:i:sP')]);
            }
        }

        return $total;
    }

    private function fotos(CarbonImmutable $agora, bool $dryRun): int
    {
        $ordens = ServiceOrder::query()->whereIn('status', [ServiceOrderStatus::Delivered->value, ServiceOrderStatus::Cancelled->value])
            ->whereIn('id', ServiceOrderAttachment::query()->select('service_order_id')->whereNull('deleted_at'))->get();
        $total = 0;
        foreach ($ordens as $os) {
            $ate = PhotoRetention::keepUntil($os);
            if ($ate === null || $agora->lessThanOrEqualTo($ate)) {
                continue;
            }
            $ids = ServiceOrderAttachment::query()->where('service_order_id', $os->id)->whereNull('deleted_at')->pluck('id')->all();
            $total += count($ids);
            if ($dryRun || $ids === []) {
                continue;
            }
            ServiceOrderAttachment::query()->whereIn('id', $ids)->update([
                'deleted_at' => $agora->format('Y-m-d H:i:sP'), 'deleted_by_user_id' => null, 'deleted_reason' => self::MOTIVO,
            ]);
            (new ServiceOrderEvent)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'type' => ServiceOrderEventType::AttachmentRemoved,
                'actor_user_id' => null,
                'occurred_at' => $agora,
                'reason' => 'Retenção automática (D-44)',
                'payload' => json_encode(['system' => 'retencao', 'attachments' => count($ids)], JSON_THROW_ON_ERROR),
            ])->save();
        }

        return $total;
    }

    private function mensagens(CarbonImmutable $agora, bool $dryRun): int
    {
        $vencidas = DB::table('whatsapp_messages')->whereNull('redacted_at')->whereIn('status', self::FINAIS)
            ->where('created_at', '<=', $agora->subDays(self::DIAS_MENSAGENS)->format('Y-m-d H:i:sP'));
        if ($dryRun) {
            return $vencidas->count();
        }

        return $vencidas->update(['to_phone' => null, 'payload_vars' => '{}', 'error_message' => null, 'redacted_at' => $agora->format('Y-m-d H:i:sP')]);
    }

    private function arquivos(CarbonImmutable $agora, bool $dryRun): int
    {
        $limite = $agora->subDays(self::DIAS_ARQUIVO_REMOVIDO_A_MAO)->format('Y-m-d H:i:sP');
        $linhas = ServiceOrderAttachment::query()->whereNotNull('deleted_at')->whereNull('file_purged_at')
            ->where(fn ($q) => $q->where('deleted_reason', self::MOTIVO)->orWhere('deleted_at', '<=', $limite))->get(['id', 'storage_key']);
        if ($dryRun) {
            return $linhas->count();
        }
        $disco = Storage::disk(UploadServiceOrderAttachment::DISK);
        foreach ($linhas as $l) {
            $disco->delete((string) $l->storage_key);   // arquivo ja ausente nao e erro: a etapa e idempotente
        }
        ServiceOrderAttachment::query()->whereIn('id', $linhas->pluck('id')->all())->update(['file_purged_at' => $agora->format('Y-m-d H:i:sP')]);

        return $linhas->count();
    }
}
