<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelos de dados de loja usam este trait (AGENTS.md secao 7). A RLS do banco e a defesa adicional;
 * este escopo e a primeira barreira. store_id nunca vem de mass assignment (SEC-006).
 */
trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope(new StoreScope);

        static::creating(function (Model $model): void {
            $atual = app(CurrentStore::class)->require();
            $informado = $model->getAttribute('store_id');
            if ($informado !== null && (int) $informado !== $atual) {
                throw CrossStoreWriteException::outraLoja();
            }
            $model->setAttribute('store_id', $atual);
        });

        static::updating(function (Model $model): void {
            app(CurrentStore::class)->require();
            if ($model->isDirty('store_id')) {
                throw CrossStoreWriteException::trocaDeLoja();
            }
        });
    }

    /**
     * store_id fica fora de mass assignment, mesmo que apareca em $fillable. forceFill (modo sem protecao)
     * ainda pode informa-lo, mas o gancho de criacao recusa qualquer valor diferente da loja do contexto.
     */
    public function isFillable($key): bool
    {
        return ($key !== 'store_id' || static::isUnguarded()) && parent::isFillable($key);
    }
}
