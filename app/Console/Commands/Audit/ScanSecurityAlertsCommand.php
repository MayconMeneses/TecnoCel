<?php

namespace App\Console\Commands\Audit;

use App\Domain\Audit\Jobs\ScanSecurityAlerts;
use App\Support\Tenancy\ActiveStores;
use Illuminate\Console\Command;

/**
 * Agendador dos alertas de seguranca (lote 6.3, SEC-027): um job por loja ativa, cada um no proprio contexto.
 * Nunca le eventos de varias lojas numa consulta.
 */
final class ScanSecurityAlertsCommand extends Command
{
    protected $signature = 'security:scan-alerts';

    protected $description = 'Verifica, por loja ativa, os limites de alerta de seguranca (falhas de login e MFA, downloads, exportacoes, papeis).';

    public function handle(ActiveStores $lojas): int
    {
        $ids = $lojas->ids();
        foreach ($ids as $id) {
            ScanSecurityAlerts::dispatch($id);
        }
        $this->info(count($ids).' loja(s) verificada(s).');

        return self::SUCCESS;
    }
}
