<?php

namespace App\Domain\Warranty\Actions;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Printing\Actions\PrintOrderTicket;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Actions\OpenServiceOrder;
use App\Domain\ServiceOrders\Data\IntakeData;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\ClaimTermEvaluator;
use App\Domain\Warranty\Models\WarrantyClaim;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Abre o retorno em garantia (lote 3.5, OS-021, OS-D04, D-03): nova OS vinculada a original entregue e consertada, com
 * cliente, aparelho e indicador de desbloqueio copiados da original no servidor (nunca da tela), e a reclamacao com a
 * cobertura pendente, na mesma transacao. O prazo e apurado e gravado, mas nao impede a abertura: a decisao e humana
 * (D-03; INTERPRETACAO a confirmar com o dono, G-25). A original entregue nao e alterada.
 */
class OpenWarrantyReturn
{
    public function __construct(private readonly OpenServiceOrder $abrir, private readonly PrintOrderTicket $cupom) {}

    public function handle(User $ator, int $originalId, string $reportedDefect, string $physicalCondition, string $accessories, ?int $claimedItemId, string $defectNoticedDate, string $creationKey): ServiceOrder
    {
        if (! $ator->hasPermission(Permission::WarrantyReturnOpen)) {
            throw new AuthorizationException('Você não tem permissão para abrir retorno em garantia.');
        }

        return DB::transaction(function () use ($ator, $originalId, $reportedDefect, $physicalCondition, $accessories, $claimedItemId, $defectNoticedDate, $creationKey): ServiceOrder {
            $original = ServiceOrder::query()->lockForUpdate()->findOrFail($originalId);
            if ($original->store_id !== $ator->store_id) {
                throw new AuthorizationException('Você não tem permissão para esta ação.');
            }
            if ($original->kind !== 'standard' || $original->status !== ServiceOrderStatus::Delivered || $original->outcome !== ServiceOrderOutcome::Repaired) {
                throw ValidationException::withMessages(['reportedDefect' => 'Retorno em garantia só para ordem entregue e consertada.']);
            }
            $dados = IntakeData::make($original->device_brand, $original->device_model, $original->device_imei ?? '', $original->device_color ?? '',
                $physicalCondition, $accessories, $original->lock_access_status->value, $reportedDefect, '',
                DeviceType::orPhone($original->device_type?->value)->value, $original->device_storage ?? '');
            $item = $this->itemReclamado($original, $claimedItemId);
            $constatado = $this->data($defectNoticedDate);
            $this->barrarSegundo($original, $creationKey);

            $retorno = $this->abrir->openWarrantyReturn($ator, $original, $dados, $creationKey);
            if (WarrantyClaim::query()->where('service_order_id', $retorno->id)->exists()) {
                return $retorno;
            }
            $agora = CarbonImmutable::now();
            (new WarrantyClaim)->forceFill([
                'store_id' => $retorno->store_id,
                'service_order_id' => $retorno->id,
                'original_service_order_id' => $original->id,
                'claimed_quote_item_id' => $item,
                'complaint_at' => Carbon::now(),
                'defect_noticed_at' => $constatado?->format('Y-m-d H:i:sP'),
                'opened_by_user_id' => $ator->id,
            ] + ClaimTermEvaluator::evaluate($original, $item, $constatado ?? $agora))->save();
            $this->cupom->onOpening($ator, $retorno->refresh());   // D-114

            return $retorno;
        });
    }

    /** Um retorno aberto por vez; a mesma chave (duplo clique) passa e devolve o retorno ja aberto. A original esta travada. */
    private function barrarSegundo(ServiceOrder $original, string $creationKey): void
    {
        $aberto = ServiceOrder::query()->where('origin_service_order_id', $original->id)->where('kind', 'warranty_return')
            ->where('creation_key', '<>', $creationKey)
            ->whereNotIn('status', [ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled])->first();
        if ($aberto !== null) {
            throw ValidationException::withMessages(['reportedDefect' => 'Esta ordem já tem um retorno em garantia aberto: OS '.$aberto->protocol().'.']);
        }
    }

    /** O item reclamado precisa ser da versao aprovada mais recente da original. */
    private function itemReclamado(ServiceOrder $original, ?int $itemId): ?int
    {
        if ($itemId === null) {
            return null;
        }
        $aprovada = QuoteVersion::query()->where('service_order_id', $original->id)->where('status', QuoteStatus::Approved)->orderByDesc('number')->first();
        $ok = $aprovada !== null && QuoteItem::query()->where('quote_version_id', $aprovada->id)->whereKey($itemId)->exists();
        if (! $ok) {
            throw ValidationException::withMessages(['claimedItemId' => 'Escolha um item do orçamento aprovado da ordem original.']);
        }

        return $itemId;
    }

    /** Dia em que o defeito ficou evidente (vicio oculto, art. 26 par. 3), opcional, nunca no futuro. */
    private function data(string $texto): ?CarbonImmutable
    {
        if (trim($texto) === '') {
            return null;
        }
        $dia = CarbonImmutable::createFromFormat('!Y-m-d', trim($texto), 'America/Fortaleza');
        if ($dia === null || $dia->format('Y-m-d') !== trim($texto) || $dia->greaterThan(CarbonImmutable::now('America/Fortaleza'))) {
            throw ValidationException::withMessages(['defectNoticedDate' => 'Informe uma data válida, que não esteja no futuro.']);
        }

        return $dia;
    }
}
