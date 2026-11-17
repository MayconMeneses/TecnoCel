<?php

namespace App\Http\Controllers\WhatsApp;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\WhatsApp\Webhook\PayloadParser;
use App\Domain\WhatsApp\Webhook\SignatureVerifier;
use App\Domain\WhatsApp\Webhook\StoreWebhookEvents;
use App\Domain\WhatsApp\Webhook\WebhookConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * POST do webhook (SEC-030, SEC-M06). Fora do grupo web: sem sessao, cookie nem CSRF; autenticado so pela assinatura
 * do corpo bruto. Assinatura ausente ou invalida: 403 e security_event sem corpo nem segredo. Valido: grava, enfileira, 200.
 */
final class ReceiveWebhookController
{
    public function __invoke(Request $request, SignatureVerifier $verifier, PayloadParser $parser, StoreWebhookEvents $store, RecordSecurityEvent $events): Response
    {
        $body = $request->getContent();
        if (strlen($body) > WebhookConfig::maxBodyBytes()) {
            return response('', 413);
        }
        $motivo = $verifier->failure($body, $request->header('X-Hub-Signature-256'));
        if ($motivo !== null) {
            $this->reject($events, $motivo);

            return response('', 403);
        }
        $json = json_decode($body, true, 16);
        if (! is_array($json) || ($json['object'] ?? null) !== 'whatsapp_business_account') {
            $this->reject($events, 'malformed_body');

            return response('', 400);
        }
        $store->handle($parser->parse($json));

        return response('', 200);
    }

    private function reject(RecordSecurityEvent $events, string $motivo): void
    {
        $events->handle(DB::connection(), SecurityEventType::WebhookInvalid, null, ['channel' => 'whatsapp', 'reason' => $motivo], SecurityEventSeverity::Warning);
    }
}
