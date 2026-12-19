<?php

namespace App\Domain\SupportMode\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\Queries\OpenSupportSession;
use App\Domain\SupportMode\SupportPermissions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Administrador libera uma area para o suporte conectado (D-85): Financeiro, Dados dos clientes ou Configuracoes, uma
 * por vez, sempre com a senha dele na hora (cinco tentativas por minuto). Vale so para esta sessao de suporte.
 */
final class ReleaseSupportArea
{
    public function __construct(private readonly OpenSupportSession $sessoes, private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $admin, string $area, string $senha): void
    {
        Gate::forUser($admin)->authorize(Permission::SupportRelease->value);
        if (! in_array($area, SupportPermissions::AREAS, true)) {
            throw ValidationException::withMessages(['area' => 'Área desconhecida.']);
        }
        $chave = 'suporte-liberar|'.$admin->id;
        if (RateLimiter::tooManyAttempts($chave, 5)) {
            throw ValidationException::withMessages(['senha' => 'Muitas tentativas. Espere um minuto e tente de novo.']);
        }
        if (! Hash::check($senha, $admin->getAuthPassword())) {
            RateLimiter::hit($chave, 60);
            throw ValidationException::withMessages(['senha' => 'Senha incorreta.']);
        }
        RateLimiter::clear($chave);

        DB::transaction(function () use ($admin, $area): void {
            $sessao = $this->sessoes->find() ?? throw ValidationException::withMessages(['area' => 'O suporte não está mais conectado.']);
            if (in_array($area, $sessao['areas'], true)) {
                return;
            }
            try {
                DB::table('support_grants')->insert(['store_id' => $admin->store_id, 'support_session_id' => $sessao['id'], 'area' => $area,
                    'granted_by_user_id' => $admin->id, 'granted_at' => now()->format('Y-m-d H:i:sP')]);
            } catch (UniqueConstraintViolationException) {
                return; // outra aba liberou ao mesmo tempo: ja esta liberada
            }
            $this->auditoria->handle($admin, AuditAction::SupportAreaReleased, $sessao['id'], null, $sessao['email'], [], ['area' => SupportPermissions::AREA_LABELS[$area]]);
        });
    }
}
