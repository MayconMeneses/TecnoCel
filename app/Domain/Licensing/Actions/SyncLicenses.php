<?php

namespace App\Domain\Licensing\Actions;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Licensing\Data\LicenseFetch;
use App\Domain\Licensing\Gateways\MasterApiGateway;
use App\Domain\Stores\ProvisionConnection;
use App\Support\Security\SecurityLog;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Licenca das lojas ligadas ao Master (D-84, PLATFORM_API.md 2). Para cada loja ativa: decifra a chave, consulta o
 * Master FORA de transacao e so depois grava, no contexto da loja. Falha mantem o ultimo resultado e marca a falha;
 * sem nenhum resultado ainda, nada e gravado (fail-open). Fase 5 (D-86): na mesma volta vem o resumo da mensalidade
 * (BillingSummaryWriter), com a falha marcada a parte; o bloqueio da loja le so o que chegou dele.
 */
final class SyncLicenses
{
    public function __construct(private readonly MasterApiGateway $master, private readonly BillingSummaryWriter $resumo) {}

    /** @return array{ok: int, failed: int} */
    public function handle(): array
    {
        $contagem = ['ok' => 0, 'failed' => 0];
        if (! $this->master->configured()) {
            return $contagem;
        }
        $ligacoes = ProvisionConnection::get()->table('platform_store_links as l')
            ->join('stores as s', 's.id', '=', 'l.store_id')->where('s.status', 'active')
            ->orderBy('l.store_id')->get(['l.store_id', 'l.api_key_encrypted']);

        foreach ($ligacoes as $ligacao) {
            $loja = (int) $ligacao->store_id;
            $chave = $this->decifrar((string) $ligacao->api_key_encrypted);
            $resultado = $chave === null ? LicenseFetch::failed('key_unreadable') : $this->master->snapshot($chave);
            $this->gravar($loja, $resultado);
            if ($resultado->succeeded() && $chave !== null) {
                $this->resumo->write($loja, $this->master->billingSummary($chave));
            }
            $contagem[$resultado->succeeded() ? 'ok' : 'failed']++;
            if ($resultado->failure === 'unauthorized') {
                SecurityLog::write(SecurityEventSeverity::Warning, 'license_unauthorized', ['store_id' => $loja]);
            }
        }

        return $contagem;
    }

    private function decifrar(string $cifrada): ?string
    {
        try {
            return Crypt::decryptString($cifrada);
        } catch (Throwable) {
            return null;
        }
    }

    private function gravar(int $loja, LicenseFetch $r): void
    {
        $conn = ProvisionConnection::get();
        $agora = now()->format('Y-m-d H:i:sP');
        ProvisionConnection::context()->run($loja, function () use ($conn, $loja, $r, $agora): void {
            if (! $r->succeeded()) {
                $conn->table('store_licenses')->where('store_id', $loja)
                    ->update(['last_failure_at' => $agora, 'last_failure_code' => $r->failure, 'updated_at' => $agora]);

                return;
            }
            $fim = $r->currentPeriodEndMs === null ? null : gmdate('Y-m-d H:i:s', intdiv($r->currentPeriodEndMs, 1000)).'+00:00';
            $conn->table('store_licenses')->upsert([[
                'store_id' => $loja, 'status' => $r->status, 'features' => json_encode($r->features, JSON_THROW_ON_ERROR),
                'current_period_end' => $fim, 'fetched_at' => $agora, 'last_failure_at' => null, 'last_failure_code' => null,
                'updated_at' => $agora,
            ]], ['store_id'], ['status', 'features', 'current_period_end', 'fetched_at', 'last_failure_at', 'last_failure_code', 'updated_at']);
        });
    }
}
