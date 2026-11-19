<?php

namespace App\Console\Commands\WhatsApp;

use App\Domain\WhatsApp\Jobs\DispatchDueFollowUps;
use App\Support\Tenancy\ActiveStores;
use Illuminate\Console\Command;

/**
 * Agendador do pos-venda (lote 4.4, REQ-039, SEC-M05): um job por loja ativa (list_active_store_ids); cada job abre o
 * proprio contexto. Nunca le dado de varias lojas numa consulta. Rodar de novo nao duplica (tarefas travadas com SKIP
 * LOCKED e uma mensagem por tarefa).
 */
final class DispatchDueFollowUpsCommand extends Command
{
    protected $signature = 'whatsapp:dispatch-due';

    protected $description = 'Despacha, por loja ativa, o agendamento das mensagens de pós-venda vencidas.';

    public function handle(ActiveStores $lojas): int
    {
        $ids = $lojas->ids();
        foreach ($ids as $id) {
            DispatchDueFollowUps::dispatch($id);
        }
        $this->info(count($ids).' loja(s) verificada(s).');

        return self::SUCCESS;
    }
}
