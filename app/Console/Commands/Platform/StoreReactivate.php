<?php

namespace App\Console\Commands\Platform;

use App\Domain\Stores\Actions\ReactivateStore;
use App\Domain\Stores\Data\PlatformInput;

final class StoreReactivate extends PlatformCommand
{
    protected $signature = 'platform:store-reactivate {id : Id da loja} {--operator= : Quem executa (obrigatorio)}';

    protected $description = 'Reativa uma loja suspensa.';

    public function handle(ReactivateStore $action): int
    {
        return $this->guarded(function () use ($action): int {
            $id = PlatformInput::storeId($this->argument('id'));
            $operador = PlatformInput::operator($this->option('operator'));
            $r = $action->handle($id, $operador);
            $this->info($r->changed ? "Loja {$id} reativada." : "Loja {$id} ja estava ativa; nada foi alterado.");

            return self::SUCCESS;
        });
    }
}
