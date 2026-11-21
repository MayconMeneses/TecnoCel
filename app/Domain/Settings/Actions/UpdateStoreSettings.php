<?php

namespace App\Domain\Settings\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Grava nome fantasia e contato da loja do ator (cria a linha no primeiro salvamento). Exige senha recente. Fica na auditoria (D-55). */
class UpdateStoreSettings
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, string $nomeFantasia, string $razaoSocial, string $documento, string $telefone, string $endereco): StoreSettings
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar as configurações da loja.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
        $campos = [
            'trade_name' => [$nomeFantasia, 2, 120, 'O nome fantasia deve ter de 2 a 120 caracteres.'],
            'legal_name' => [$razaoSocial, 0, 160, 'A razão social aceita até 160 caracteres.'],
            'tax_id' => [$documento, 0, 18, 'O CNPJ ou CPF da loja aceita até 18 caracteres.'],
            'phone' => [$telefone, 0, 20, 'O telefone aceita até 20 caracteres.'],
            'address' => [$endereco, 0, 300, 'O endereço aceita até 300 caracteres.'],
        ];
        $valores = [];
        $erros = [];
        foreach ($campos as $nome => [$valor, $min, $max, $mensagem]) {
            $valor = trim((string) preg_replace('/\s+/u', ' ', $valor));
            $tamanho = mb_strlen($valor);
            if ($tamanho > $max || ($tamanho > 0 && $tamanho < $min) || ($nome === 'trade_name' && $tamanho === 0)) {
                $erros[$nome] = $mensagem;
            }
            $valores[$nome] = $valor === '' ? null : $valor;
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return DB::transaction(function () use ($ator, $valores): StoreSettings {
            $s = StoreSettings::query()->lockForUpdate()->first() ?? new StoreSettings;
            $campos = [...AuditAction::StoreSettingsUpdated->valueFields(), ...AuditAction::StoreSettingsUpdated->nameOnlyFields()];
            $antes = $s->exists ? $s->only($campos) : [];
            $s->forceFill($valores + ['updated_by_user_id' => $ator->id, 'updated_at' => now()])->save();
            $this->auditoria->handle($ator, AuditAction::StoreSettingsUpdated, null, null, null, $antes, $s->only($campos));

            return $s;
        });
    }
}
