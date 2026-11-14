<?php

namespace App\Domain\Identity\Data;

use InvalidArgumentException;

/** Validacao da entrada do primeiro administrador (comando de plataforma); mensagens sem eco do valor. */
final class AdminInput
{
    public static function name(string $valor): string
    {
        $nome = trim((string) preg_replace('/\s+/u', ' ', $valor));
        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120 || preg_match('/[\x00-\x1F\x7F]/', $nome) === 1) {
            throw new InvalidArgumentException('O nome do administrador deve ter de 2 a 120 caracteres, sem quebra de linha.');
        }

        return $nome;
    }

    public static function email(string $valor): string
    {
        $email = mb_strtolower(trim($valor));
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Informe um e-mail válido para o administrador.');
        }

        return $email;
    }
}
