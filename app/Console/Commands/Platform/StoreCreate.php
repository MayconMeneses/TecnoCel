<?php

namespace App\Console\Commands\Platform;

use App\Domain\Stores\Actions\CreateStore;
use App\Domain\Stores\Data\PlatformInput;

final class StoreCreate extends PlatformCommand
{
    protected $signature = 'platform:store-create {name : Nome comercial da loja} {--operator= : Quem executa (obrigatorio, vai para o evento de auditoria)}';

    protected $description = 'Cria uma loja (D-13). Repetir com o mesmo nome nao duplica.';

    public function handle(CreateStore $action): int
    {
        return $this->guarded(function () use ($action): int {
            $nome = PlatformInput::name((string) $this->argument('name'));
            $operador = PlatformInput::operator($this->option('operator'));
            $r = $action->handle($nome, $operador);
            $this->info($r->changed ? "Loja criada (id {$r->store->getKey()})." : "Loja ja existe (id {$r->store->getKey()}); nada foi alterado.");
            $this->line('O primeiro administrador da loja e criado em outro comando, previsto no lote 1.5.');

            return self::SUCCESS;
        });
    }
}
