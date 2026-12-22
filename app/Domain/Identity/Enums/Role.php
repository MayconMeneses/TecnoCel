<?php

namespace App\Domain\Identity\Enums;

use App\Domain\Identity\RolePermissions;

/** Papeis da v1 (G-18a). Um usuario pode acumular papeis (tabela user_roles); as permissoes efetivas sao a uniao. */
enum Role: string
{
    case Administrator = 'administrator';
    case Attendant = 'attendant';
    case Technician = 'technician';

    /** @return list<Permission> */
    public function permissions(): array
    {
        return RolePermissions::for($this);
    }

    /**
     * Papeis que podem ser o tecnico responsavel de uma OS (D-94): o administrador tem todas as funcoes.
     *
     * @return list<self>
     */
    public static function repairers(): array
    {
        return [self::Administrator, self::Technician];
    }

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrador',
            self::Attendant => 'Atendente',
            self::Technician => 'Técnico',
        };
    }
}
