<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Auth\Access\AuthorizationException;

/** Configuracao da loja do ator (instancia vazia se ainda nao foi salva). So quem gerencia a loja le. */
class ShowStoreSettings
{
    public function handle(User $ator): StoreSettings
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para ver as configurações da loja.');
        }

        return StoreSettings::query()->first() ?? new StoreSettings;
    }
}
