<?php

namespace App\Domain\Identity;

use RuntimeException;

/** A acao exige senha confirmada recentemente e a janela expirou. */
final class RecentPasswordRequiredException extends RuntimeException
{
    public static function make(): self
    {
        return new self('Confirme a senha para continuar.');
    }
}
