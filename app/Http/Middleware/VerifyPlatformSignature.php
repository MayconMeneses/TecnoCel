<?php

namespace App\Http\Middleware;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\ProvisionConnection;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Assinatura das rotas que o Master chama (PLATFORM_API.md 3.1): HMAC-SHA256 de "timestamp\nnonce\ncorpo cru" com
 * TECNOCEL_PROVISION_SECRET, data a no maximo 60 s e nonce de uso unico (10 min). A assinatura e conferida antes de
 * gravar o nonce, para requisicao sem assinatura nao encher a tabela. Recusa: 401 sem corpo, sem dizer o motivo.
 */
final class VerifyPlatformSignature
{
    public function __construct(private readonly RecordSecurityEvent $events) {}

    public function handle(Request $request, Closure $next): Response
    {
        $motivo = $this->motivo($request);
        if ($motivo !== null) {
            $this->events->handle(DB::connection(), SecurityEventType::PlatformRequestRejected, null,
                ['channel' => 'platform', 'reason' => $motivo], SecurityEventSeverity::Warning);

            return response('', 401);
        }

        return $next($request);
    }

    private function motivo(Request $request): ?string
    {
        $segredo = (string) config('tecnocel.provision.secret');
        if (strlen($segredo) < 32 || str_starts_with($segredo, 'CHANGE_ME')) {
            return 'not_configured';
        }
        $data = (string) $request->header('x-tecnocel-timestamp', '');
        $nonce = (string) $request->header('x-tecnocel-nonce', '');
        $assinatura = (string) $request->header('x-tecnocel-signature', '');
        if (preg_match('/^\d{1,12}$/', $data) !== 1 || preg_match('/^[0-9a-f]{32}$/', $nonce) !== 1
            || preg_match('/^[0-9a-f]{64}$/', $assinatura) !== 1) {
            return 'malformed_headers';
        }
        if (abs(time() - (int) $data) > (int) config('tecnocel.provision.tolerance_seconds')) {
            return 'stale_timestamp';
        }
        $esperada = hash_hmac('sha256', $data."\n".$nonce."\n".$request->getContent(), $segredo);
        if (! hash_equals($esperada, $assinatura)) {
            return 'bad_signature';
        }

        return $this->usarNonce($nonce) ? null : 'replayed_nonce';
    }

    /** Insercao atomica: a chave primaria barra a repeticao mesmo com duas requisicoes ao mesmo tempo. */
    private function usarNonce(string $nonce): bool
    {
        $conn = ProvisionConnection::get();
        $limite = now()->subSeconds((int) config('tecnocel.provision.nonce_ttl_seconds'))->format('Y-m-d H:i:sP');
        $conn->table('platform_request_nonces')->where('received_at', '<', $limite)->delete();

        return $conn->table('platform_request_nonces')->insertOrIgnore(['nonce' => $nonce]) === 1;
    }
}
