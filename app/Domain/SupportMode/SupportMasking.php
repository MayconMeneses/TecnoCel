<?php

namespace App\Domain\SupportMode;

use App\Domain\Identity\Models\User;

/**
 * Mascara de cliente para o suporte (D-82, D-85): enquanto o administrador nao libera "Dados dos clientes", o nome sai
 * com as iniciais ("Ma*** S***"), o telefone com DDD e os dois ultimos digitos ("(85) *****-**12") e o resto (endereco,
 * observacoes) nao aparece. Para quem nao e o Suporte, nada muda.
 */
final class SupportMasking
{
    public static function active(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSupport() && ! in_array('customers', app(SupportAccess::class)->releasedAreas(), true);
    }

    public static function name(?string $nome): ?string
    {
        if ($nome === null || trim($nome) === '' || ! self::active()) {
            return $nome;
        }
        $partes = preg_split('/\s+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $partes === [] ? 'Cliente' : implode(' ', array_map(
            fn (string $p, int $i): string => mb_substr($p, 0, $i === 0 ? 2 : 1).'***', $partes, array_keys($partes)));
    }

    public static function phone(?string $telefone): ?string
    {
        if ($telefone === null || ! self::active()) {
            return $telefone;
        }
        $digitos = (string) preg_replace('/\D/', '', $telefone);
        if (strlen($digitos) >= 12 && str_starts_with($digitos, '55')) {
            $digitos = substr($digitos, 2);
        }

        return strlen($digitos) >= 10 ? '('.substr($digitos, 0, 2).') *****-**'.substr($digitos, -2) : '*****'.substr($digitos, -2);
    }

    /** Campo de cliente que o suporte nao ve enquanto a area esta fechada (endereco, observacoes). */
    public static function hidden(?string $valor): ?string
    {
        return self::active() ? null : $valor;
    }
}
