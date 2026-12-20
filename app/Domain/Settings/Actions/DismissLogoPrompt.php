<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/** Marca que o administrador ja passou pela tela "Logo da sua loja" (D-87): ela nao volta mais. Repetir nao muda nada. */
class DismissLogoPrompt
{
    public function handle(User $ator): void
    {
        if ($ator->logo_prompt_seen_at !== null) {
            return;
        }
        DB::transaction(function () use ($ator): void {
            $ator->forceFill(['logo_prompt_seen_at' => now()])->save();
        });
    }
}
