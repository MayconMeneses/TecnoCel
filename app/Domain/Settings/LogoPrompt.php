<?php

namespace App\Domain\Settings;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\BillingStatus;

/**
 * Tela "Logo da sua loja" no primeiro acesso (D-87): o administrador da loja (store.settings.manage) que ainda nao
 * passou por ela e levado a ela uma vez, quando chega ao painel. Nao vale para o suporte nem para loja bloqueada por
 * falta de pagamento (la ela nao abre e viraria um vai e volta). Fica marcada por pessoa em users.logo_prompt_seen_at.
 * A loja de apresentacao do dono pula a tela (config tecnocel.logo_prompt_skip_stores, D-91).
 */
final class LogoPrompt
{
    public static function pending(User $ator): bool
    {
        return ! in_array($ator->store_id, (array) config('tecnocel.logo_prompt_skip_stores'), true)
            && $ator->logo_prompt_seen_at === null
            && ! $ator->isSupport()
            && $ator->hasPermission(Permission::StoreSettingsManage)
            && ! app(BillingStatus::class)->blocked($ator->store_id);
    }
}
