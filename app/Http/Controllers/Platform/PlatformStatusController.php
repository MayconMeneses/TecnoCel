<?php

namespace App\Http\Controllers\Platform;

use App\Domain\Licensing\Jobs\RefreshLicenses;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Rotas publicas que o Master consulta (PLATFORM_API.md 3.2): prontidao, versao e o aviso que antecipa a licenca.
 * Fora do grupo web (sem sessao nem cookie), com limite por IP; nada aqui le ou muda dado de loja.
 */
final class PlatformStatusController extends Controller
{
    public function ready(): JsonResponse
    {
        try {
            DB::table('migrations')->limit(1)->exists();
        } catch (Throwable) {
            return response()->json(['ok' => false], 503, ['Cache-Control' => 'no-store']);
        }

        return response()->json(['ok' => true], 200, ['Cache-Control' => 'no-store']);
    }

    public function version(): JsonResponse
    {
        $versao = substr((string) preg_replace('/[^A-Za-z0-9._+-]/', '', (string) config('tecnocel.version')), 0, 64);
        $commit = (string) config('tecnocel.commit');

        return response()->json([
            'version' => $versao === '' ? 'dev' : $versao,
            'commit' => preg_match('/^[0-9a-f]{7,40}$/', $commit) === 1 ? $commit : null,
        ], 200, ['Cache-Control' => 'public, max-age=30']);
    }

    /** Sem autenticacao (contrato): so agenda a rodada de licenca, que roda com dados do proprio servidor. */
    public function refreshLicense(): JsonResponse
    {
        RefreshLicenses::dispatch();

        return response()->json(['accepted' => true], 202);
    }
}
