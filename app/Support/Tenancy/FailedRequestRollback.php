<?php

namespace App\Support\Tenancy;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso interno de SetStoreContext: o Laravel converte a excecao da rota em resposta antes de ela voltar ao middleware,
 * e a transacao da loja confirmaria o que foi gravado ate o erro. Lancar esta excecao dentro da transacao a desfaz;
 * o middleware devolve a resposta de erro original.
 */
final class FailedRequestRollback extends RuntimeException
{
    public function __construct(public readonly Response $response)
    {
        parent::__construct('Requisicao terminou em erro; transacao desfeita.');
    }
}
