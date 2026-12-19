<?php

namespace App\Domain\SupportMode\Queries;

use Illuminate\Support\Facades\DB;

/**
 * Sessao de suporte aberta na loja atual (sem saida e dentro do prazo), para a faixa e a tela de liberacao do
 * administrador. Le pela RLS da loja; o fim pelo Master chega aqui quando o suporte faz a proxima requisicao ou o
 * prazo vence.
 */
final class OpenSupportSession
{
    /** @return array{id: int, email: string, started_at: string, expires_at: string, areas: list<string>}|null */
    public function find(): ?array
    {
        $sessao = DB::table('support_sessions')->whereNull('ended_at')->where('expires_at', '>', now())
            ->orderByDesc('id')->first(['id', 'platform_admin_email', 'started_at', 'expires_at']);
        if ($sessao === null) {
            return null;
        }
        $areas = DB::table('support_grants')->where('support_session_id', $sessao->id)->whereNull('revoked_at')->orderBy('area')->pluck('area')->all();

        return ['id' => (int) $sessao->id, 'email' => (string) $sessao->platform_admin_email, 'started_at' => (string) $sessao->started_at,
            'expires_at' => (string) $sessao->expires_at, 'areas' => array_values(array_map('strval', $areas))];
    }
}
