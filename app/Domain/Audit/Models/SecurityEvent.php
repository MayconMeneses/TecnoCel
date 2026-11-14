<?php

namespace App\Domain\Audit\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Evento de seguranca (somente leitura via modelo; a gravacao e RecordSecurityEvent). Tabela P4 + P2:
 * a leitura passa pela RLS (loja atual) e o banco recusa UPDATE e DELETE. store_id e anulavel (P4), por isso
 * o modelo nao usa BelongsToStore, que exigiria contexto e store_id obrigatorio.
 */
final class SecurityEvent extends Model
{
    public $timestamps = false;

    protected $table = 'security_events';

    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['context' => 'array', 'occurred_at' => 'datetime'];
    }
}
