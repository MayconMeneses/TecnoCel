<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Activation\ActivationLink;
use App\Domain\Stores\ProvisionConnection;
use Illuminate\Support\Facades\Hash;

/**
 * O administrador da loja nova cria a propria senha pelo link (D-109). O codigo e gasto na mesma transacao que grava a
 * senha: dois envios juntos so valem uma vez, e um erro no meio nao queima o link. Quem ja entrou no sistema nao tem a
 * senha trocada por um link antigo.
 */
final class ActivateLogin
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    /** Falso para codigo errado, vencido, ja usado ou loja suspensa, sem dizer qual. */
    public function handle(string $codigo, string $senha): bool
    {
        $conn = ProvisionConnection::get();
        $hash = Hash::make($senha);

        return $conn->transaction(function () use ($conn, $codigo, $hash): bool {
            $link = $conn->table('login_activations')->where('token_hash', ActivationLink::hash($codigo))
                ->whereNull('used_at')->where('expires_at', '>', now()->format('Y-m-d H:i:sP'))->first(['id', 'store_id', 'user_id']);
            if ($link === null || $conn->table('stores')->where('id', $link->store_id)->value('status') !== 'active') {
                return false;
            }
            $loja = (int) $link->store_id;
            $usuario = (int) $link->user_id;

            return ProvisionConnection::context()->run($loja, function () use ($conn, $link, $loja, $usuario, $hash): bool {
                $agora = now()->format('Y-m-d H:i:sP');
                $gasto = $conn->table('login_activations')->where('id', $link->id)->whereNull('used_at')->update(['used_at' => $agora]);
                $gravou = $gasto === 1 ? $conn->table('users')->where('id', $usuario)->where('status', 'active')->whereNull('last_login_at')
                    ->update(['password' => $hash, 'password_must_change' => false, 'updated_at' => $agora]) : 0;
                if ($gravou === 1) {
                    $this->audit->handle($conn, SecurityEventType::LoginActivated, $loja, ['store_id' => $loja, 'target_id' => $usuario]);
                }

                return $gravou === 1;
            });
        });
    }
}
