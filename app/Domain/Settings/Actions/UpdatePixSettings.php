<?php

namespace App\Domain\Settings\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Finance\Pix\PixKey;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Grava a chave Pix, o nome e a cidade do recebedor (D-67). Os tres juntos ou nenhum (apagar desliga o QR com valor).
 * Nome e cidade sem acento e no limite do BR Code (25 e 15). Quem gerencia a loja, com senha recente; na auditoria so o
 * nome dos campos (a chave pode ser CPF ou telefone). A chave vai no formato do Pix conforme o tipo escolhido (PixKey):
 * celular sempre com +55, para o banco do cliente achar a chave ao ler o QR.
 */
final class UpdatePixSettings
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, string $tipo, string $chave, string $nome, string $cidade): StoreSettings
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar o Pix da loja.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
        $chave = trim($chave);
        $limpo = fn (string $v): string => trim((string) preg_replace('/\s+/', ' ', Str::ascii($v)));
        [$nome, $cidade] = [$limpo($nome), $limpo($cidade)];
        $vazio = $chave === '' && $nome === '' && $cidade === '';
        $erros = [];
        if (! $vazio) {
            if (! array_key_exists($tipo, PixKey::TYPES)) {
                $erros['pixKeyType'] = 'Escolha o tipo da chave Pix.';
            } elseif ($chave === '') {
                $erros['pixKey'] = 'Informe a chave Pix.';
            } else {
                try {
                    $chave = PixKey::normalize($tipo, $chave);
                } catch (\InvalidArgumentException $e) {
                    $erros['pixKey'] = $e->getMessage();
                }
            }
            if ($nome === '' || strlen($nome) > 25) {
                $erros['pixName'] = 'Nome do recebedor de 1 a 25 letras, sem acento (como aparece no banco).';
            }
            if ($cidade === '' || strlen($cidade) > 15) {
                $erros['pixCity'] = 'Cidade de 1 a 15 letras, sem acento.';
            }
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return DB::transaction(function () use ($ator, $vazio, $chave, $nome, $cidade): StoreSettings {
            $s = StoreSettings::query()->lockForUpdate()->first() ?? new StoreSettings;
            $campos = ['pix_key', 'pix_merchant_name', 'pix_merchant_city'];
            $antes = $s->exists ? $s->only($campos) : [];
            $s->forceFill([
                'pix_key' => $vazio ? null : $chave,
                'pix_merchant_name' => $vazio ? null : $nome,
                'pix_merchant_city' => $vazio ? null : $cidade,
                'updated_by_user_id' => $ator->id,
                'updated_at' => now(),
            ])->save();
            $this->auditoria->handle($ator, AuditAction::PixSettingsChanged, null, null, null, $antes, $s->only($campos));

            return $s;
        });
    }
}
