<?php

namespace App\Livewire\Identity\Users\Concerns;

use App\Domain\Identity\Models\User;

/** Apoio das telas de usuarios: o ator vem da sessao autenticada e a senha recente e pedida pela rota do Fortify. */
trait UsesAdminSession
{
    protected function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    protected function askPassword(string $returnTo): void
    {
        session()->put('url.intended', $returnTo);
        $this->redirectRoute('password.confirm');
    }
}
