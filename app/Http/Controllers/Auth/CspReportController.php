<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Http\Controllers\Controller;
use App\Support\Security\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

/** Recebe relatorios de violacao da CSP (em bloqueio desde o lote 6.2). Grava so a diretiva e o host bloqueado; nunca o corpo. */
final class CspReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $corpo = strlen($request->getContent()) <= 8192 ? json_decode($request->getContent(), true) : null;
        $relatorio = is_array($corpo) && is_array($corpo['csp-report'] ?? null) ? $corpo['csp-report'] : [];
        $diretiva = is_string($relatorio['violated-directive'] ?? null) ? $relatorio['violated-directive'] : '';
        $bloqueado = is_string($relatorio['blocked-uri'] ?? null) ? (string) parse_url($relatorio['blocked-uri'], PHP_URL_HOST) : '';
        try {
            SecurityLog::write(SecurityEventSeverity::Warning, SecurityEventType::CspViolation->value, [
                'directive' => preg_replace('/[^a-z-]/', '', strtolower(substr($diretiva, 0, 40))),
                'blocked_host' => preg_replace('/[^a-z.-]/', '', strtolower(substr($bloqueado, 0, 100))),
            ]);
        } catch (InvalidArgumentException) {
            // Relatorio com conteudo proibido no log: descartado.
        }

        return response()->noContent();
    }
}
