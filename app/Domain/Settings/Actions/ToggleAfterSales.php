<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Liga ou desliga o pos-venda automatico por WhatsApp da loja (lote 4.4, D-09: so ligar depois de confirmar o custo).
 * Exige store.settings.manage e senha recente; a mudanca vai para security_events com o valor anterior.
 */
class ToggleAfterSales
{
    public function __construct(private readonly RecordSecurityEvent $auditoria) {}

    public function handle(User $ator, bool $ligado): StoreSettings
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar as configurações da loja.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }

        return DB::transaction(function () use ($ator, $ligado): StoreSettings {
            $s = StoreSettings::query()->lockForUpdate()->first() ?? new StoreSettings;
            $antes = (bool) ($s->whatsapp_after_sales_enabled ?? false);
            $s->forceFill(['whatsapp_after_sales_enabled' => $ligado, 'updated_by_user_id' => $ator->id, 'updated_at' => now()])->save();
            $this->auditoria->handle(DB::connection(), SecurityEventType::StoreAfterSalesToggled, $ator->store_id, ['previous' => $antes, 'new' => $ligado], userId: $ator->id);

            return $s;
        });
    }
}
