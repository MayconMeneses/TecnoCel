<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\PlatformConnection;
use App\Domain\Stores\StoreNotFoundException;
use InvalidArgumentException;

/**
 * Caminho de plataforma da redefinicao de MFA (D-26): o operador, com acesso ao servidor, zera o TOTP de quem
 * perdeu o dispositivo (inclusive o unico administrador da loja). Nao reaproveita ResetUserMfa porque aquela
 * Action exige um usuario administrador autenticado, com senha recente e nunca sobre si; afrouxar o
 * UserAdminGuard abriria a regra para a web. Aqui nao ha usuario ator: o ator e o operador (--operator),
 * gravado em security_events. Roda pela conexao do dono, dentro do contexto da loja (RLS forcada).
 * Recusa loja inexistente ou suspensa, e usuario inexistente, de outra loja ou inativo.
 */
final class ResetUserMfaByOperator
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    public function handle(int $storeId, string $email, string $operator): void
    {
        $conn = PlatformConnection::get();
        $conn->transaction(function () use ($conn, $storeId, $email, $operator): void {
            $loja = $conn->table('stores')->where('id', $storeId)->first();
            if ($loja === null) {
                throw StoreNotFoundException::make();
            }
            if ($loja->status !== 'active') {
                throw new InvalidArgumentException('A loja está suspensa; reative-a antes de redefinir o MFA.');
            }
            PlatformConnection::context()->run($storeId, function () use ($conn, $storeId, $email, $operator): void {
                $alvo = $conn->table('users')->where('store_id', $storeId)->where('email', $email)->lockForUpdate()->first();
                if ($alvo === null || $alvo->status !== 'active') {
                    throw new InvalidArgumentException('Usuário ativo não encontrado nesta loja.');
                }
                $conn->table('users')->where('id', $alvo->id)->where('store_id', $storeId)->update([
                    'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null, 'remember_token' => null,
                ]);
                $conn->table('sessions')->where('user_id', $alvo->id)->delete();
                $this->audit->handle($conn, SecurityEventType::UserMfaResetByOperator, $storeId, [
                    'operator' => $operator, 'store_id' => $storeId, 'target_id' => (int) $alvo->id,
                ], SecurityEventSeverity::Warning);
            });
        });
    }
}
