<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Models\User;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Foto do item do estoque (D-89). O item vem pelo public_id com o escopo da loja da sessao: de outra loja, ou sem foto,
 * responde 404. Cache privado de um dia; o endereco leva a versao, entao foto nova muda o endereco.
 */
final class StockPhotoController
{
    public function __invoke(Request $request, string $item): Response
    {
        abort_unless($request->user() instanceof User, 403);
        $registro = StockItem::query()->where('public_id', $item)->firstOrFail();
        Gate::authorize('view', $registro);
        $bytes = StockPhoto::bytes($registro);
        abort_if($bytes === null, 404);
        $etag = '"'.substr(hash('sha256', $bytes), 0, 16).'"';
        $cabecalhos = ['Cache-Control' => 'private, max-age=86400', 'ETag' => $etag, 'X-Content-Type-Options' => 'nosniff'];
        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, $cabecalhos);
        }

        return response($bytes, 200, ['Content-Type' => 'image/jpeg', 'Content-Disposition' => 'inline', ...$cabecalhos]);
    }
}
