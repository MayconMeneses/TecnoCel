<?php

namespace App\Support\Security;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use Illuminate\Support\Facades\Log;

/** Canal de log de seguranca (config/logging.php, canal "security"): JSON, separado do log operacional. */
final class SecurityLog
{
    /** @param  array<string, mixed>  $context */
    public static function write(SecurityEventSeverity $severity, string $event, array $context = []): void
    {
        $limpo = SecurityContext::clean($context);
        $nivel = match ($severity) {
            SecurityEventSeverity::Info => 'info',
            SecurityEventSeverity::Warning => 'warning',
            SecurityEventSeverity::Critical => 'critical',
        };
        Log::channel('security')->log($nivel, $event, $limpo);
    }
}
