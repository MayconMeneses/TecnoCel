<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\ListUpcomingDeliveries;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Entregas com hora marcada, em JSON, para o aviso no topo das telas (D-77). A loja vem da sessao. */
final class UpcomingDeliveriesController extends Controller
{
    public function __invoke(Request $request, ListUpcomingDeliveries $listar): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $agora = CarbonImmutable::now();

        return response()->json(['agora' => $agora->toIso8601String(), 'entregas' => $listar->handle($user, $agora)], 200, ['Cache-Control' => 'private, no-store']);
    }
}
