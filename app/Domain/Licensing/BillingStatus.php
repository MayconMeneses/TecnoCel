<?php

namespace App\Domain\Licensing;

use App\Domain\Stores\ProvisionConnection;
use Throwable;

/**
 * Ultimo resumo da mensalidade da loja (D-86), lido uma vez por requisicao. Le pela conexao da plataforma, que so
 * enxerga as tabelas de ligacao (como SupportLinkLookup), no contexto da loja; o tecnocel_app continua sem acesso a
 * store_licenses (T-20). Falha aberta: sem ligacao com o Master, sem resumo recebido (billing_blocked nulo) ou com erro
 * de banco nesta leitura, a loja nao e bloqueada.
 */
final class BillingStatus
{
    private const COLUNAS = ['l.billing_status', 'l.billing_blocked', 'l.billing_amount', 'l.billing_plan_key', 'l.billing_plan_name',
        'l.billing_period_end', 'l.past_due_since', 'l.grace_ends_at', 'l.auto_billing', 'l.billing_fetched_at', 'l.billing_failure_code'];

    /** @var array<int, object|false> resumo por loja; false = nenhum */
    private array $lidos = [];

    /** Resumo recebido do Master para a loja ligada, ou null. */
    public function summary(int $loja): ?object
    {
        if ($loja < 1) {
            return null;
        }
        if (! array_key_exists($loja, $this->lidos)) {
            $this->lidos[$loja] = $this->ler($loja) ?? false;
        }

        return $this->lidos[$loja] === false ? null : $this->lidos[$loja];
    }

    public function blocked(int $loja): bool
    {
        return ($this->summary($loja)->billing_blocked ?? null) === true;
    }

    /** Esquece o que foi lido (o resumo muda na proxima volta da sincronizacao). */
    public function forget(): void
    {
        $this->lidos = [];
    }

    private function ler(int $loja): ?object
    {
        try {
            $linha = ProvisionConnection::context()->run($loja, fn () => ProvisionConnection::get()->table('store_licenses as l')
                ->join('platform_store_links as p', 'p.store_id', '=', 'l.store_id')
                ->where('l.store_id', $loja)->whereNotNull('l.billing_blocked')->first(self::COLUNAS));
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return is_object($linha) ? $linha : null;
    }
}
