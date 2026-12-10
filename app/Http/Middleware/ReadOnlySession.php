<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\SessionManager;
use SessionHandlerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rota de consulta em segundo plano (D-77): le a sessao, mas nao a grava nem devolve cookie. Assim ela nao consome a
 * mensagem da proxima tela, nao sobrescreve o que outra requisicao gravou ao mesmo tempo e nao adia a saida por
 * inatividade. Roda antes do StartSession (prioridade em bootstrap/app.php).
 */
final class ReadOnlySession
{
    public function __construct(private SessionManager $sessoes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $sessao = $this->sessoes->driver();
        $original = $sessao->getHandler();
        $sessao->setHandler($this->soLeitura($original));
        try {
            $resposta = $next($request);
        } finally {
            $sessao->setHandler($original);
        }
        foreach ($resposta->headers->getCookies() as $cookie) {
            $resposta->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }

        return $resposta;
    }

    private function soLeitura(SessionHandlerInterface $original): SessionHandlerInterface
    {
        return new class($original) extends NullSessionHandler
        {
            public function __construct(private SessionHandlerInterface $original) {}

            public function read($sessionId): string
            {
                return (string) $this->original->read($sessionId);
            }
        };
    }
}
