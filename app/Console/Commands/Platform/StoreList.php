<?php

namespace App\Console\Commands\Platform;

use App\Domain\Stores\Actions\ListStores;
use App\Domain\Stores\Data\PlatformInput;
use App\Domain\Stores\Enums\StoreStatus;
use InvalidArgumentException;

final class StoreList extends PlatformCommand
{
    protected $signature = 'platform:store-list {--status= : active ou suspended} {--operator= : Quem executa (obrigatorio)}';

    protected $description = 'Lista lojas (id, nome, situacao e datas). Nao le dado de cliente.';

    public function handle(ListStores $action): int
    {
        return $this->guarded(function () use ($action): int {
            $operador = PlatformInput::operator($this->option('operator'));
            $filtro = $this->option('status');
            $status = null;
            if ($filtro !== null && $filtro !== '') {
                $status = StoreStatus::tryFrom((string) $filtro) ?? throw new InvalidArgumentException('--status deve ser active ou suspended.');
            }
            $lojas = $action->handle($operador, $status);
            $this->table(
                ['id', 'nome', 'situacao', 'criada em', 'suspensa em'],
                $lojas->map(fn ($l) => [
                    $l->getKey(), $l->name, $l->status->value,
                    $l->created_at?->toDateTimeString(), $l->suspended_at?->toDateTimeString(),
                ])->all(),
            );

            return self::SUCCESS;
        });
    }
}
