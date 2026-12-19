<?php

namespace App\Http\Controllers\Support;

use App\Domain\SupportMode\Queries\OpenSupportSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/** Consulta leve da faixa "O suporte está conectado" (D-85, aviso a cada 30 s como o da D-77). A loja vem da sessao. */
final class SupportStatusController extends Controller
{
    public function __invoke(OpenSupportSession $sessoes): JsonResponse
    {
        $sessao = $sessoes->find();

        return response()->json(['conectado' => $sessao !== null, 'email' => $sessao['email'] ?? null], 200, ['Cache-Control' => 'private, no-store']);
    }
}
