<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Escopo global: filtra pela loja do contexto e lanca excecao se nao houver contexto (falha fechado).
 *
 * @implements Scope<Model>
 */
final class StoreScope implements Scope
{
    /** @param  Builder<covariant Model>  $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('store_id'), '=', app(CurrentStore::class)->require());
    }
}
