<?php

namespace App\Domain\Warranty\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Parametro da garantia legal (P3, da plataforma, sem loja): dias e marco inicial definidos pelo parecer juridico
 * (G-13). A aplicacao so le; a escrita e do dono (migration ou comando de plataforma). Imutavel: correcao = nova linha.
 *
 * @property int $id
 * @property Carbon $effective_from
 * @property int $legal_days
 * @property string $start_basis
 * @property string $legal_review_ref
 */
final class WarrantyLegalParameter extends Model
{
    public $timestamps = false;

    protected $table = 'warranty_legal_parameters';

    protected $guarded = ['*'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'legal_days' => 'integer',
        ];
    }
}
