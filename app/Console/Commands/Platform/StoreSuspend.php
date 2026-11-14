<?php

namespace App\Console\Commands\Platform;

use App\Domain\Stores\Actions\SuspendStore;
use App\Domain\Stores\Data\PlatformInput;

final class StoreSuspend extends PlatformCommand
{
    protected $signature = 'platform:store-suspend {id : Id da loja} {--reason= : Motivo (obrigatorio)} {--operator= : Quem executa (obrigatorio)} {--force : Dispensa a pergunta de confirmacao}';

    protected $description = 'Suspende uma loja: bloqueia contexto de requisicao e jobs. Acao com confirmacao.';

    public function handle(SuspendStore $action): int
    {
        return $this->guarded(function () use ($action): int {
            $id = PlatformInput::storeId($this->argument('id'));
            $operador = PlatformInput::operator($this->option('operator'));
            $motivo = PlatformInput::reason($this->option('reason'));
            if (! $this->option('force') && ! $this->confirm("Suspender a loja {$id}? Usuarios e jobs dela deixam de funcionar.", false)) {
                $this->warn('Cancelado; nada foi alterado.');

                return self::FAILURE;
            }
            $r = $action->handle($id, $motivo, $operador);
            $this->info($r->changed ? "Loja {$id} suspensa." : "Loja {$id} ja estava suspensa; nada foi alterado.");

            return self::SUCCESS;
        });
    }
}
