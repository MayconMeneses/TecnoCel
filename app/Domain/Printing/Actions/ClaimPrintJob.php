<?php

namespace App\Domain\Printing\Actions;

use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Domain\Printing\PrintBytes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Entrega o proximo cupom ao posto que pediu. Um cupom vai para um posto so (linha travada, dois postos nao pegam o mesmo).
 * Quem pegou e sumiu nao gera segunda via automatica: o cupom fica como falha e alguem decide reimprimir.
 */
final class ClaimPrintJob
{
    /** @return array{id: string, bytes: string}|null */
    public function handle(PrintDevice $aparelho): ?array
    {
        return DB::transaction(function () use ($aparelho): ?array {
            $agora = Carbon::now();
            $aparelho->forceFill(['last_seen_at' => $agora])->save();
            PrintJob::query()->where('status', 'pending')->where('expires_at', '<=', $agora->format('Y-m-d H:i:sP'))->update(['status' => 'expired', 'finished_at' => $agora]);
            PrintJob::query()->where('status', 'printing')->where('claimed_at', '<=', $agora->copy()->subMinutes(2)->format('Y-m-d H:i:sP'))
                ->update(['status' => 'failed', 'error' => 'O posto parou no meio da impressão.', 'finished_at' => $agora]);
            $job = PrintJob::query()->where('status', 'pending')->where(fn ($q) => $q->whereNull('device_id')->orWhere('device_id', $aparelho->id))
                ->orderBy('id')->lock('for update skip locked')->first();
            if ($job === null) {
                return null;
            }
            $job->forceFill(['status' => 'printing', 'claimed_at' => $agora, 'device_id' => $aparelho->id, 'attempts' => $job->attempts + 1])->save();

            return ['id' => $job->public_id, 'bytes' => base64_encode(PrintBytes::of($job, $aparelho))];
        });
    }
}
