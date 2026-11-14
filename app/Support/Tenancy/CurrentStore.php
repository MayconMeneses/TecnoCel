<?php

namespace App\Support\Tenancy;

/**
 * Loja do contexto atual (D-01, T-02). Vive so durante uma requisicao ou job, dentro da transacao aberta
 * por StoreContext; nunca vem de URL, corpo ou propriedade Livewire.
 */
final class CurrentStore
{
    private ?int $id = null;

    public function has(): bool
    {
        return $this->id !== null;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    /** Falha fechado: sem contexto de loja nao ha consulta nem gravacao. */
    public function require(): int
    {
        return $this->id ?? throw NoStoreContextException::semContexto();
    }

    public function set(int $storeId): void
    {
        if ($storeId < 1) {
            throw NoStoreContextException::identificadorInvalido();
        }
        $this->id = $storeId;
    }

    public function clear(): void
    {
        $this->id = null;
    }
}
