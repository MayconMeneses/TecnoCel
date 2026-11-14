<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\TemporaryPassword;
use App\Domain\Stores\PlatformConnection;
use App\Domain\Stores\StoreNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

/**
 * Cria o primeiro administrador de uma loja (D-13), pela conexao do dono e dentro do contexto da loja (RLS forcada).
 * Senha temporaria devolvida uma unica vez; troca obrigatoria no 1o acesso; sem TOTP (o cadastro e forcado ao entrar).
 * Recusa loja inexistente, suspensa, que ja tenha administrador ou e-mail ja usado. O evento nao leva senha nem e-mail.
 */
final class CreateStoreAdmin
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    public function handle(int $storeId, string $name, string $email, string $operator): string
    {
        $conn = PlatformConnection::get();
        $senha = TemporaryPassword::generate();

        try {
            $conn->transaction(function () use ($conn, $storeId, $name, $email, $operator, $senha): void {
                $loja = $conn->table('stores')->where('id', $storeId)->first();
                if ($loja === null) {
                    throw StoreNotFoundException::make();
                }
                if ($loja->status !== 'active') {
                    throw new InvalidArgumentException('A loja está suspensa; reative-a antes de criar o administrador.');
                }
                PlatformConnection::context()->run($storeId, function () use ($conn, $storeId, $name, $email, $operator, $senha): void {
                    if ($conn->table('user_roles')->where('role', Role::Administrator->value)->exists()) {
                        throw new InvalidArgumentException('A loja já tem administrador; os demais usuários são criados por ele.');
                    }
                    $userId = (int) $conn->table('users')->insertGetId([
                        'store_id' => $storeId, 'name' => $name, 'email' => $email, 'password' => Hash::make($senha),
                        'status' => 'active', 'password_must_change' => true,
                    ]);
                    $conn->table('user_roles')->insert(['store_id' => $storeId, 'user_id' => $userId, 'role' => Role::Administrator->value]);
                    $this->audit->handle($conn, SecurityEventType::StoreAdminCreated, $storeId, [
                        'operator' => $operator, 'store_id' => $storeId, 'target_id' => $userId,
                    ]);
                });
            });
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException('Este e-mail já está em uso.');
        }

        return $senha;
    }
}
