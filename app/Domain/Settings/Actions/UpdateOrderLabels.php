<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Labels\LabelSize;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Liga (com o tamanho) ou desliga (null) a etiqueta com QR Code da loja (D-104). Exige store.settings.manage e senha
 * recente, como as outras configuracoes; a mudanca vai para security_events com o valor anterior.
 */
class UpdateOrderLabels
{
    public function __construct(private readonly RecordSecurityEvent $auditoria) {}

    public function handle(User $ator, ?LabelSize $tamanho): StoreSettings
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar as configurações da loja.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }

        return DB::transaction(function () use ($ator, $tamanho): StoreSettings {
            $s = StoreSettings::query()->lockForUpdate()->first() ?? new StoreSettings;
            $antes = $s->order_label_size?->value;
            $s->forceFill(['order_label_size' => $tamanho, 'updated_by_user_id' => $ator->id, 'updated_at' => now()])->save();
            $this->auditoria->handle(DB::connection(), SecurityEventType::StoreOrderLabelsChanged, $ator->store_id, ['previous' => $antes, 'new' => $tamanho?->value], userId: $ator->id);

            return $s;
        });
    }
}
