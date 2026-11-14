<?php

namespace App\Domain\Identity\Data;

use App\Domain\Identity\Enums\Role;
use Illuminate\Validation\ValidationException;

/** Converte a escolha de papeis da tela em Role validados (lista permitida, sem repeticao, ao menos um). */
final class RoleSelection
{
    /**
     * @param  array<array-key, mixed>  $valores
     * @return list<Role>
     */
    public static function from(array $valores): array
    {
        $papeis = [];
        foreach ($valores as $valor) {
            $papel = is_string($valor) ? Role::tryFrom($valor) : null;
            if ($papel === null) {
                throw ValidationException::withMessages(['roles' => 'Papel inválido.']);
            }
            $papeis[$papel->value] = $papel;
        }
        if ($papeis === []) {
            throw ValidationException::withMessages(['roles' => 'Escolha ao menos um papel.']);
        }

        return array_values($papeis);
    }

    /** @param  list<Role>  $papeis */
    public static function csv(array $papeis): string
    {
        return implode(',', array_map(fn (Role $r) => $r->value, $papeis));
    }
}
