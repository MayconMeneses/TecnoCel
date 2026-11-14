<?php

namespace Tests\Support;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

/** Modelo da tabela-sonda (so existe no banco de teste); exercita BelongsToStore. store_id esta em $fillable de proposito. */
class RlsProbe extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'rls_probes';

    protected $fillable = ['label', 'store_id'];
}
