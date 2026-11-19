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
use Illuminate\Validation\ValidationException;

/**
 * Garantia contratual da loja (lote 3.4, OS-016, OS-019): dias que se somam a garantia legal (nunca a reduzem: so 0 a
 * 3650) e o texto do termo (art. 50; validacao juridica antes da producao, OS-020). Texto novo sobe a versao, e as OS ja
 * entregues guardam o termo do dia. Exige store.settings.manage e senha recente; a mudanca vai para security_events
 * com os numeros anteriores e novos, sem o texto.
 */
class UpdateWarrantyTerms
{
    public const MAX_DAYS = 3650;

    public const MAX_TEXT = 8000;

    public function __construct(private readonly RecordSecurityEvent $auditoria) {}

    public function handle(User $ator, string $days, string $termsText): StoreSettings
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar as configurações da loja.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
        $dias = preg_match('/^\d{1,4}$/', trim($days)) === 1 ? (int) trim($days) : -1;
        $texto = trim(str_replace("\r\n", "\n", $termsText));
        $erros = [];
        if ($dias < 0 || $dias > self::MAX_DAYS) {
            $erros['contractualDays'] = 'Informe de 0 a 3650 dias. A garantia contratual só soma à legal; não pode reduzi-la.';
        }
        if (mb_strlen($texto) > self::MAX_TEXT) {
            $erros['termsText'] = 'O termo de garantia aceita até 8000 caracteres.';
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return DB::transaction(function () use ($ator, $dias, $texto): StoreSettings {
            $s = StoreSettings::query()->lockForUpdate()->first() ?? new StoreSettings;
            $diasAntes = (int) ($s->contractual_warranty_days ?? 0);
            $versaoAntes = (int) ($s->warranty_terms_version ?? 1);
            $textoNovo = $texto === '' ? null : $texto;
            $versao = $s->exists && $s->warranty_terms_text !== $textoNovo ? $versaoAntes + 1 : $versaoAntes;
            $s->forceFill([
                'contractual_warranty_days' => $dias,
                'warranty_terms_text' => $textoNovo,
                'warranty_terms_version' => $versao,
                'updated_by_user_id' => $ator->id,
                'updated_at' => now(),
            ])->save();
            $this->auditoria->handle(DB::connection(), SecurityEventType::StoreWarrantyTermsChanged, $ator->store_id, [
                'previous_days' => $diasAntes, 'new_days' => $dias, 'previous_version' => $versaoAntes, 'new_version' => $versao,
            ], userId: $ator->id);

            return $s;
        });
    }
}
