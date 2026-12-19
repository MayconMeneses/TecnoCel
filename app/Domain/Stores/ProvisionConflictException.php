<?php

namespace App\Domain\Stores;

use RuntimeException;

/** Cadastro recusado por colisao (409): nome de loja ou e-mail de login ja usados por outro cliente. */
final class ProvisionConflictException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason === 'email_taken' ? 'E-mail de login ja usado em outra loja.' : 'Ja existe loja com este nome.');
    }
}
