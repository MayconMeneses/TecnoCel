<?php

namespace App\Domain\Stores\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\ProvisionConnection;

/**
 * Libera, para uma loja, um e-mail de login ja usado em outra (D-96): pedido do Master, nunca do app. So abre a excecao;
 * o usuario continua sendo um por loja, com senha e MFA proprios. Repetir nao muda nada.
 */
final class ReleaseLoginEmail
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    /** Falso se nao ha loja ligada a este cliente do Master. */
    public function handle(int $clientId, string $email, string $operator): bool
    {
        $conn = ProvisionConnection::get();
        $loja = $conn->table('platform_store_links')->where('client_id', $clientId)->value('store_id');
        if ($loja === null) {
            return false;
        }
        ProvisionConnection::context()->run((int) $loja, fn () => $this->release((int) $loja, $clientId, $email, $operator));

        return true;
    }

    /** Dentro do contexto da loja na conexao da plataforma. */
    public function release(int $loja, int $clientId, string $email, string $operator): void
    {
        $conn = ProvisionConnection::get();
        if ($conn->table('login_email_releases')->insertOrIgnore(['store_id' => $loja, 'email' => $email]) > 0) {
            $this->audit->handle($conn, SecurityEventType::LoginEmailReleased, $loja,
                ['operator' => $operator, 'store_id' => $loja, 'client_id' => $clientId], SecurityEventSeverity::Warning);
        }
    }
}
