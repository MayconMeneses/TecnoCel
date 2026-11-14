<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Troca da propria senha (inclui a troca obrigatoria do primeiro acesso, D-13). Exige a senha atual, rejeita
 * senha igual a atual, limpa password_must_change e derruba as demais sessoes do usuario.
 */
class ChangeOwnPassword
{
    public function __construct(private readonly RecordAuthEvent $events) {}

    public function handle(User $user, string $senhaAtual, string $novaSenha, string $sessaoAtual): void
    {
        if (! Hash::check($senhaAtual, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'A senha atual não confere.']);
        }
        if (Hash::check($novaSenha, $user->password)) {
            throw ValidationException::withMessages(['password' => 'A nova senha precisa ser diferente da atual.']);
        }

        DB::transaction(function () use ($user, $novaSenha, $sessaoAtual): void {
            $user->forceFill(['password' => $novaSenha, 'password_must_change' => false])->save();
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $sessaoAtual)->delete();
            $this->events->handle(SecurityEventType::PasswordChanged, $user->store_id, $user->id);
        });
    }
}
