<?php

namespace App\Domain\SupportMode\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

/**
 * Sessao de suporte gravada na loja (T-21), so para leitura: mostra na Auditoria e no estoque o e-mail de quem do
 * suporte fez a alteracao. A gravacao e das Actions do Modo Suporte.
 *
 * @property int $id
 * @property string $platform_admin_email
 */
final class SupportSessionRecord extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'support_sessions';

    protected $guarded = ['*'];

    /** Nome mostrado como autor: "Suporte (e-mail)". */
    public function actorName(): string
    {
        return 'Suporte ('.$this->platform_admin_email.')';
    }
}
