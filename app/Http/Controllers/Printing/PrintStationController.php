<?php

namespace App\Http\Controllers\Printing;

use App\Domain\Printing\Actions\ClaimPrintJob;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Conversa do posto de impressao (navegador do balcao) com a fila: pega o proximo cupom e avisa se saiu. A loja vem da sessao. */
final class PrintStationController extends Controller
{
    public function claim(string $device, ClaimPrintJob $pegar): JsonResponse
    {
        $cupom = $pegar->handle(PrintDevice::query()->where('public_id', $device)->whereNull('archived_at')->firstOrFail());

        return response()->json(['cupom' => $cupom])->header('Cache-Control', 'no-store');
    }

    public function finish(Request $request, string $job): JsonResponse
    {
        $dados = $request->validate(['ok' => ['required', 'boolean'], 'erro' => ['nullable', 'string', 'max:200']]);
        DB::transaction(function () use ($job, $dados): void {
            $j = PrintJob::query()->where('public_id', $job)->lockForUpdate()->firstOrFail();
            if ($j->status === 'printing') {
                $j->forceFill(['status' => $dados['ok'] ? 'printed' : 'failed', 'error' => $dados['ok'] ? null : ($dados['erro'] ?? 'A impressora não respondeu.'), 'finished_at' => Carbon::now()])->save();
            }
        });

        return response()->json(['ok' => true]);
    }
}
