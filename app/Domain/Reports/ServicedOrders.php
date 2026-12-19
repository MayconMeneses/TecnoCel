<?php

namespace App\Domain\Reports;

use App\Domain\SupportMode\SupportMasking;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;

/**
 * Servicos realizados por OS (D-52): uma linha por OS com a primeira conclusao no periodo, com o nome do cliente, o
 * aparelho, os itens do orcamento aprovado vigente (servicos e pecas, D-48) e a etapa atual; a tela abre a OS, onde
 * ficam o que foi feito, a garantia e a abertura do retorno. So na tela (quem tem report.view): o CSV continua sem dado
 * pessoal. Camada Reports: SQL de leitura com store_id explicito, ate LIMITE linhas (mais recentes primeiro).
 */
final class ServicedOrders
{
    public const LIMITE = 200;

    public function __construct(private readonly CurrentStore $loja) {}

    /** @return list<array{public_id: string, number: int, number_year: int, customer: string, device: string, items: string, stage: string, concluded_at: string}> */
    public function list(Period $p): array
    {
        $sql = <<<'SQL'
            WITH p AS (SELECT CAST(? AS bigint) AS loja, CAST(? AS timestamptz) AS de, CAST(? AS timestamptz) AS ate),
            concluidas AS (
              SELECT e.service_order_id, min(e.occurred_at) AS primeira FROM service_order_events e, p
              WHERE e.store_id = p.loja AND e.action = 'concluir_servico' GROUP BY e.service_order_id
            ), versao AS (
              SELECT DISTINCT ON (v.service_order_id) v.id, v.service_order_id FROM service_order_quote_versions v, p
              WHERE v.store_id = p.loja AND v.status = 'approved' ORDER BY v.service_order_id, v.number DESC
            )
            SELECT so.public_id, so.number, so.number_year, c.name AS customer, trim(so.device_brand || ' ' || so.device_model) AS device, so.status,
                   k.primeira AS concluded_at,
                   coalesce((SELECT string_agg(CASE WHEN i.quantity > 1 THEN i.quantity || ' × ' ELSE '' END || i.description, ', ' ORDER BY i.id)
                             FROM service_order_quote_items i WHERE i.store_id = so.store_id AND i.quote_version_id = v.id), '') AS items
            FROM concluidas k
            JOIN p ON true
            JOIN service_orders so ON so.store_id = p.loja AND so.id = k.service_order_id
            JOIN customers c ON c.store_id = so.store_id AND c.id = so.customer_id
            LEFT JOIN versao v ON v.service_order_id = so.id
            WHERE k.primeira >= p.de AND k.primeira < p.ate
            ORDER BY k.primeira DESC, so.id DESC
            SQL.' LIMIT '.self::LIMITE;

        return array_map(fn (object $l): array => [
            'public_id' => (string) $l->public_id, 'number' => (int) $l->number, 'number_year' => (int) $l->number_year, 'customer' => (string) SupportMasking::name((string) $l->customer), 'device' => (string) $l->device,
            'items' => (string) $l->items, 'stage' => (string) $l->status, 'concluded_at' => (string) $l->concluded_at,
        ], DB::select($sql, [$this->loja->require(), $p->from(), $p->until()]));
    }
}
