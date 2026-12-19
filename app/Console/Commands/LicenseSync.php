<?php

namespace App\Console\Commands;

use App\Domain\Licensing\Actions\SyncLicenses;
use Illuminate\Console\Command;

/** Tarefa agendada a cada 5 min (D-84): licenca de cada loja ligada ao Master. Sem SAAS_CORE_URL, nao faz nada. */
final class LicenseSync extends Command
{
    protected $signature = 'platform:license-sync';

    protected $description = 'Atualiza a licenca das lojas ligadas ao Master (sync.mySnapshot)';

    public function handle(SyncLicenses $sync): int
    {
        $r = $sync->handle();
        $this->line("licencas: {$r['ok']} atualizadas, {$r['failed']} com falha");

        return self::SUCCESS;
    }
}
