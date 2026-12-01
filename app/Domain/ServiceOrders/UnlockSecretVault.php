<?php

namespace App\Domain\ServiceOrders;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\LockAccessStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cofre da senha de desbloqueio do aparelho (D-70). Guarda so o texto criptografado com a chave da aplicacao, numa
 * tabela propria; nunca devolve a senha sem autorizacao e registra na auditoria cada vez que alguem a ve (sem a senha).
 * Quem ve: o tecnico atribuido a OS e o administrador, tambem depois da entrega (retorno em garantia). A senha some no
 * cancelamento (gatilho no banco) e, na OS entregue, no fim da garantia (retention:purge; decisao do dono de 2026-11-29).
 * Chamar dentro do contexto da loja (RLS).
 */
final class UnlockSecretVault
{
    public const MAX = 60;

    public function __construct(private readonly RecordSecurityEvent $evento) {}

    /** Texto da senha ou do padrao, sem espacos nas pontas; vazio = nada a guardar. */
    public static function clean(string $texto): string
    {
        $limpo = trim((string) preg_replace('/\s+/u', ' ', $texto));
        if (mb_strlen($limpo) > self::MAX) {
            throw ValidationException::withMessages(['unlockCode' => 'A senha ou o padrão pode ter até '.self::MAX.' caracteres.']);
        }

        return $limpo;
    }

    /** Guarda a senha da OS (so quando o cliente informou o desbloqueio). Repetir o mesmo envio nao duplica. */
    public function store(User $ator, ServiceOrder $os, string $texto): void
    {
        $limpo = self::clean($texto);
        if ($limpo === '' || $os->lock_access_status !== LockAccessStatus::InformedByCustomer) {
            return;
        }
        DB::table('service_order_unlock_secrets')->insertOrIgnore([
            'store_id' => $os->store_id,
            'service_order_id' => $os->id,
            'ciphertext' => Crypt::encryptString($limpo),
            'created_by_user_id' => $ator->id,
        ]);
    }

    public function exists(ServiceOrder $os): bool
    {
        return DB::table('service_order_unlock_secrets')->where('store_id', $os->store_id)->where('service_order_id', $os->id)->exists();
    }

    public static function canReveal(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id
            && (in_array(Role::Administrator, $ator->roles(), true) || ($os->assigned_technician_id !== null && $os->assigned_technician_id === $ator->id))
            && $os->status !== ServiceOrderStatus::Cancelled;
    }

    /** Mostra a senha a quem pode e registra a visualizacao. Sem permissao: 403; sem senha guardada: null. */
    public function reveal(User $ator, ServiceOrder $os): ?string
    {
        abort_unless(self::canReveal($ator, $os), 403);
        $cifra = DB::table('service_order_unlock_secrets')->where('store_id', $os->store_id)->where('service_order_id', $os->id)->value('ciphertext');
        if (! is_string($cifra)) {
            return null;
        }
        try {
            $senha = Crypt::decryptString($cifra);
        } catch (DecryptException) {
            return null;
        }
        $this->evento->handle(DB::connection(), SecurityEventType::UnlockSecretViewed, $os->store_id, ['service_order_id' => $os->id], userId: $ator->id);

        return $senha;
    }
}
