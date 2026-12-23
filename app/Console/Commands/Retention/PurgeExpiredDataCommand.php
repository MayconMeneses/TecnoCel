<?php

namespace App\Console\Commands\Retention;

use App\Domain\Retention\Actions\PurgeExpiredData;
use App\Support\Tenancy\ActiveStores;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Eliminacao automatica dos dados vencidos (D-46), uma loja ativa de cada vez, cada uma no proprio contexto. Com
 * --dry-run so conta e mostra o que seria eliminado; rode assim antes da primeira execucao real. Depois da eliminacao,
 * o unico caminho de volta e o backup (rotacao de 30 dias).
 */
final class PurgeExpiredDataCommand extends Command
{
    protected $signature = 'retention:purge {--dry-run : So conta o que seria eliminado, sem apagar nada}';

    protected $description = 'Elimina os dados vencidos pela politica da D-44 (fotos, senhas de desbloqueio e assinaturas das OS e conteudo das mensagens), por loja ativa.';

    public function handle(ActiveStores $lojas, PurgeExpiredData $purga): int
    {
        $simulacao = (bool) $this->option('dry-run');
        $agora = CarbonImmutable::now();
        foreach ($lojas->ids() as $id) {
            $c = $purga->handle($id, $agora, $simulacao);
            $this->line(sprintf('loja %d: %d foto(s) vencida(s), %d arquivo(s), %d mensagem(ns), %d senha(s) de desbloqueio, %d assinatura(s)%s', $id, $c['photos'], $c['files'], $c['messages'], $c['unlocks'], $c['signatures'], $simulacao ? ' (simulacao, nada apagado)' : ''));
        }

        return self::SUCCESS;
    }
}
