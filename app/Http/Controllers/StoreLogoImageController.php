<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Models\User;
use App\Domain\Settings\StoreLogo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logotipo da loja para a barra do topo (D-87). A loja vem so do usuario da sessao, nunca do endereco: nao ha como pedir
 * o de outra loja. Sem logotipo, 404 (a barra entao usa a logo do sistema). Cache privado com ETag pelo conteudo.
 */
final class StoreLogoImageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $ator = $request->user();
        abort_unless($ator instanceof User, 403);
        $bytes = StoreLogo::bytes($ator->store_id);
        abort_if($bytes === null, 404);
        $etag = '"'.substr(hash('sha256', $bytes), 0, 16).'"';
        $cabecalhos = ['Cache-Control' => 'private, max-age=86400', 'ETag' => $etag, 'X-Content-Type-Options' => 'nosniff'];
        if (in_array($etag, $request->getETags(), true)) {
            return response('', 304, $cabecalhos);
        }

        return response($bytes, 200, $cabecalhos + ['Content-Type' => 'image/jpeg', 'Content-Disposition' => 'inline']);
    }
}
