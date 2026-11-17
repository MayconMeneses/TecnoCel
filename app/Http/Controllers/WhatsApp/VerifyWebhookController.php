<?php

namespace App\Http\Controllers\WhatsApp;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\WhatsApp\Webhook\WebhookConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** GET de verificacao da Meta: devolve hub.challenge so com hub.verify_token correto (tempo constante); senao 403. */
final class VerifyWebhookController
{
    public function __invoke(Request $request, RecordSecurityEvent $events): Response
    {
        $esperado = WebhookConfig::verifyToken();
        $token = $request->query('hub_mode') === 'subscribe' ? $request->query('hub_verify_token') : null;
        $challenge = $request->query('hub_challenge');
        if ($esperado !== null && is_string($token) && hash_equals($esperado, $token)
            && is_string($challenge) && preg_match('/^[A-Za-z0-9._-]{1,200}$/', $challenge) === 1) {
            return response($challenge, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
        }
        $events->handle(DB::connection(), SecurityEventType::WebhookInvalid, null,
            ['channel' => 'whatsapp', 'reason' => $esperado === null ? 'not_configured' : 'verify_failed'], SecurityEventSeverity::Warning);

        return response('', 403);
    }
}
