<?php

namespace App\Domain\Identity\Data;

use App\Domain\Identity\Models\User;

/** Usuario criado (ou com senha redefinida) e a senha temporaria, que so existe em memoria para ser exibida uma vez. */
final class NewUserResult
{
    public function __construct(
        public readonly User $user,
        #[\SensitiveParameter] public readonly string $temporaryPassword,
    ) {}
}
