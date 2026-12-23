<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabecalhos de seguranca (SECURITY_BASELINE secao 7). CSP em bloqueio desde o lote 6.2 (G6-04), sem unsafe-eval
 * nem unsafe-inline, com nonce por requisicao em script-src e style-src (T-12) e relatorio das violacoes em /csp-report.
 * D-53: 'wasm-unsafe-eval' so para o leitor de codigo pela camera (WebAssembly servido pelo proprio sistema; nao libera
 * eval de JavaScript) e camera=(self) na Permissions-Policy.
 * O nonce e definido antes de a resposta ser montada, para o Livewire e as views o aplicarem.
 */
final class SecurityHeaders
{
    /** D-93: so o PDF do termo de garantia e o do comprovante de entrada (D-101) podem abrir num quadro do proprio sistema, para ir direto a impressora. */
    private const FRAMED_PDFS = ['vendas.termo', 'ordens.termo', 'ordens.comprovante'];

    public static function policy(string $nonce, string $quadro = "'none'"): string
    {
        return "default-src 'self'; script-src 'self' 'nonce-{$nonce}' 'wasm-unsafe-eval'; style-src 'self' 'nonce-{$nonce}'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors {$quadro}; report-uri /csp-report";
    }

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        Vite::useCspNonce($nonce);

        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $noQuadro = $request->routeIs(...self::FRAMED_PDFS) && $response->headers->get('Content-Type') === 'application/pdf';
        $response->headers->set('X-Frame-Options', $noQuadro ? 'SAMEORIGIN' : 'DENY');
        // D-99: o endereco do acompanhamento e a propria chave de acesso; nao vai para outro site.
        $response->headers->set('Referrer-Policy', $request->routeIs('acompanhar') ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=()');
        // Isolamento de origem (ZAP 90004): tudo e servido pelo proprio sistema, sem recurso de outra origem.
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Embedder-Policy', 'require-corp');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy', self::policy($nonce, $noQuadro ? "'self'" : "'none'"));
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
