<?php

namespace Tests\Support;

use App\Domain\Licensing\BillingStatus;
use App\Domain\Stores\ProvisionConnection;

/** Apoio da fase 5 (D-86): resumo da mensalidade gravado na licenca da loja, como a sincronizacao grava. */
final class BillingFixture
{
    /**
     * Grava (ou troca) o resumo da loja e esquece o que a requisicao ja tinha lido.
     *
     * @param  array<string, mixed>  $campos
     */
    public static function resumo(int $loja, array $campos = []): void
    {
        $agora = now()->format('Y-m-d H:i:sP');
        $linha = array_merge([
            'store_id' => $loja, 'status' => 'active', 'features' => '[]', 'fetched_at' => $agora, 'updated_at' => $agora,
            'billing_status' => 'active', 'billing_blocked' => false, 'billing_amount' => '159.90', 'billing_plan_key' => 'tecnocel_mensal',
            'billing_plan_name' => 'Tecnocel', 'billing_period_end' => '2027-01-20 03:00:00+00:00', 'past_due_since' => null,
            'grace_ends_at' => null, 'auto_billing' => false, 'billing_fetched_at' => $agora,
        ], $campos);
        ProvisionConnection::context()->run($loja, fn () => ProvisionConnection::get()->table('store_licenses')
            ->upsert([$linha], ['store_id'], array_values(array_diff(array_keys($linha), ['store_id']))));
        app(BillingStatus::class)->forget();
    }

    /** Loja ativa que nunca foi ligada ao Master (sem platform_store_links). */
    public static function lojaSemLigacao(): int
    {
        $nome = PlatformFixture::nomeUnico('Loja Sem Ligacao');
        ProvisionConnection::get()->table('stores')->insert(['name' => $nome]);

        return (int) ProvisionConnection::get()->table('stores')->where('name', $nome)->value('id');
    }

    public static function bloquear(int $loja): void
    {
        self::resumo($loja, ['billing_status' => 'ended', 'billing_blocked' => true]);
    }
}
