<?php

namespace App\Http\Controllers;

use App\Domain\ServiceOrders\Actions\LoadTrackingPage;
use App\Domain\ServiceOrders\Tracking\TrackingToken;
use App\Support\Tenancy\StoreContext;
use App\Support\Tenancy\StoreStatusGuard;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pagina publica de acompanhamento da OS (D-99). Fora do grupo web: sem sessao, sem cookie, so leitura. A loja vem da
 * assinatura do codigo, conferida antes de abrir o contexto. Codigo errado, link cancelado, vencido ou loja suspensa dao
 * a mesma resposta 404, para nao dizer a quem tenta se o link existiu.
 */
final class TrackingPageController extends Controller
{
    public function __invoke(string $token, StoreStatusGuard $status, StoreContext $contexto, LoadTrackingPage $carregar): Response
    {
        $ids = TrackingToken::read($token);
        $pagina = $ids === null || ! $status->isActive($ids['storeId']) ? null
            : $contexto->run($ids['storeId'], fn () => $carregar->handle($ids['linkId']));

        return ($pagina === null
            ? response()->view('acompanhar.indisponivel', status: 404)
            : response()->view('acompanhar.pagina', ['p' => $pagina]))
            ->withHeaders(['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
