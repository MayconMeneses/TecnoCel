<?php

namespace App\Domain\Licensing\Jobs;

use App\Domain\Licensing\Actions\SyncLicenses;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Antecipa a tarefa de licenca quando o Master avisa (webhook). Unico por 60 s: avisos repetidos viram uma rodada. */
final class RefreshLicenses implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 60;

    public int $tries = 1;

    public function handle(SyncLicenses $sync): void
    {
        $sync->handle();
    }
}
