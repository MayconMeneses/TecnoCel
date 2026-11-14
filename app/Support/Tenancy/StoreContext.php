<?php

namespace App\Support\Tenancy;

use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Abre a transacao e define o contexto de loja (T-02): set_config('app.store_id', id, true) e local a
 * transacao, entao some no commit, no rollback e na excecao (nunca usar o terceiro argumento false).
 * Chamada HTTP externa nunca entra aqui dentro.
 */
final class StoreContext
{
    public function __construct(
        private readonly CurrentStore $current,
        private readonly ConnectionInterface $db,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(int $storeId, Closure $callback): mixed
    {
        if ($storeId < 1) {
            throw NoStoreContextException::identificadorInvalido();
        }
        if ($this->current->has()) {
            throw StoreContextAlreadySetException::naAplicacao();
        }

        return $this->db->transaction(function () use ($storeId, $callback) {
            if ($this->contextoNaConexao() !== null) {
                throw StoreContextAlreadySetException::naConexao();
            }
            $this->db->select("select set_config('app.store_id', ?, true)", [(string) $storeId]);
            $this->current->set($storeId);

            try {
                return $callback();
            } finally {
                $this->current->clear();
            }
        });
    }

    /** Valor atual de app.store_id na conexao (null ou vazio = sem contexto). */
    private function contextoNaConexao(): ?string
    {
        $linha = $this->db->selectOne("select nullif(current_setting('app.store_id', true), '') as valor");

        return $linha === null ? null : ($linha->valor === null ? null : (string) $linha->valor);
    }
}
