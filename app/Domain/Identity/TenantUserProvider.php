<?php

namespace App\Domain\Identity;

use App\Support\Tenancy\NoStoreContextException;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Provedor de usuarios que falha fechado: sem contexto de loja (sessao sem loja, loja suspensa) nao ha usuario
 * autenticado, em vez de excecao 500. O escopo global e a RLS continuam impedindo qualquer outra leitura.
 */
final class TenantUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        try {
            return parent::retrieveById($identifier);
        } catch (NoStoreContextException) {
            return null;
        }
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        try {
            return parent::retrieveByToken($identifier, $token);
        } catch (NoStoreContextException) {
            return null;
        }
    }

    /** @param  array<string, mixed>  $credentials */
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        try {
            return parent::retrieveByCredentials($credentials);
        } catch (NoStoreContextException) {
            return null;
        }
    }
}
