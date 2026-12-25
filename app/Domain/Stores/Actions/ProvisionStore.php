<?php

namespace App\Domain\Stores\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Activation\ActivationLink;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\TemporaryPassword;
use App\Domain\Stores\Data\ProvisionRequest;
use App\Domain\Stores\Data\ProvisionResult;
use App\Domain\Stores\ProvisionConflictException;
use App\Domain\Stores\ProvisionConnection;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

/**
 * Cadastro de loja pelo Master (PLATFORM_API.md 3.1, T-20), pela conexao tecnocel_platform.
 * Cliente novo: loja, administrador, papel, ligacao e evento numa transacao (201).
 * Mesmo clientId de novo (reenvio, decisao do dono de 2026-12-18): nao duplica a loja, troca a chave e, se o
 * administrador nunca entrou, gera nova senha temporaria (200). Nome ou e-mail de outro cliente: 409.
 */
final class ProvisionStore
{
    public function __construct(private readonly RecordSecurityEvent $audit, private readonly ReleaseLoginEmail $liberar) {}

    public function handle(ProvisionRequest $pedido): ProvisionResult
    {
        try {
            return $this->reenviar($pedido) ?? $this->criar($pedido);
        } catch (UniqueConstraintViolationException $e) {
            // Duas chamadas do mesmo cliente ao mesmo tempo: a segunda vira reenvio.
            $reenvio = $this->reenviar($pedido);
            if ($reenvio !== null) {
                return $reenvio;
            }
            throw new ProvisionConflictException(str_contains($e->getMessage(), 'users_email_unique') ? 'email_taken' : 'store_name_taken');
        }
    }

    private function criar(ProvisionRequest $pedido): ProvisionResult
    {
        $conn = ProvisionConnection::get();
        $senha = TemporaryPassword::generate();

        return $conn->transaction(function () use ($conn, $pedido, $senha): ProvisionResult {
            $loja = (int) $conn->table('stores')->insertGetId(['name' => $pedido->storeName]);
            $codigo = ProvisionConnection::context()->run($loja, function () use ($conn, $pedido, $senha, $loja): ?string {
                if ($pedido->allowSharedEmail) {
                    $this->liberar->release($loja, $pedido->clientId, $pedido->adminEmail, $pedido->operator);
                }
                $usuario = (int) $conn->table('users')->insertGetId([
                    'store_id' => $loja, 'name' => $pedido->adminName, 'email' => $pedido->adminEmail,
                    'password' => Hash::make($senha), 'status' => 'active', 'password_must_change' => true,
                ]);
                $conn->table('user_roles')->insert(['store_id' => $loja, 'user_id' => $usuario, 'role' => Role::Administrator->value]);
                $conn->table('platform_store_links')->insert([
                    'store_id' => $loja, 'client_id' => $pedido->clientId, 'admin_user_id' => $usuario,
                    'api_key_encrypted' => Crypt::encryptString($pedido->apiKey),
                ]);
                $this->audit->handle($conn, SecurityEventType::StoreProvisioned, $loja, [
                    'operator' => $pedido->operator, 'store_id' => $loja, 'client_id' => $pedido->clientId, 'target_id' => $usuario,
                ]);

                return $pedido->activation ? ActivationLink::issue($loja, $usuario) : null;
            });

            // Com o link, a senha gerada nao e entregue a ninguem: so serve para a conta nascer fechada.
            return new ProvisionResult($loja, true, $pedido->activation ? null : $senha, $codigo, $this->criadoEm($pedido->clientId));
        });
    }

    private function reenviar(ProvisionRequest $pedido): ?ProvisionResult
    {
        $conn = ProvisionConnection::get();
        $ligacao = $conn->table('platform_store_links')->where('client_id', $pedido->clientId)->first();
        if ($ligacao === null) {
            return null;
        }
        $loja = (int) $ligacao->store_id;

        return ProvisionConnection::context()->run($loja, function () use ($conn, $pedido, $ligacao, $loja): ProvisionResult {
            $agora = now()->format('Y-m-d H:i:sP');
            $conn->table('platform_store_links')->where('store_id', $loja)
                ->update(['api_key_encrypted' => Crypt::encryptString($pedido->apiKey), 'updated_at' => $agora]);
            $senha = null;
            $codigo = null;
            $admin = $ligacao->admin_user_id === null ? null
                : $conn->table('users')->where('id', (int) $ligacao->admin_user_id)->first(['id', 'last_login_at']);
            if ($admin !== null && $admin->last_login_at === null && ! ActivationLink::wasUsed($loja, (int) $admin->id)) {
                if ($pedido->activation) {
                    $codigo = ActivationLink::issue($loja, (int) $admin->id);
                } else {
                    // A senha temporaria nova substitui qualquer link que tenha ficado em aberto.
                    ActivationLink::revoke($loja, (int) $admin->id);
                    $senha = TemporaryPassword::generate();
                    $conn->table('users')->where('id', (int) $admin->id)
                        ->update(['password' => Hash::make($senha), 'password_must_change' => true, 'updated_at' => $agora]);
                }
            }
            $this->audit->handle($conn, SecurityEventType::StoreProvisionResent, $loja, [
                'operator' => $pedido->operator, 'store_id' => $loja, 'client_id' => $pedido->clientId, 'admin_reset' => $senha !== null || $codigo !== null,
            ]);

            return new ProvisionResult($loja, false, $senha, $codigo, $this->criadoEm($pedido->clientId));
        });
    }

    /** Hora em que a ligacao (e o login do administrador) nasceu, na mesma transacao da loja. Nunca muda. */
    private function criadoEm(int $cliente): int
    {
        $criado = ProvisionConnection::get()->table('platform_store_links')->where('client_id', $cliente)->value('created_at');

        return (int) CarbonImmutable::parse((string) $criado)->getTimestampMs();
    }
}
