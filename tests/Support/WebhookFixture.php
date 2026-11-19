<?php

namespace Tests\Support;

use App\Domain\Stores\PlatformConnection;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/** Apoio dos testes do webhook do WhatsApp: segredos ficticios, corpo assinado e mensagens sinteticas. */
final class WebhookFixture
{
    public const SECRET = 'app-secret-ficticio-de-teste-7c1e';

    public const VERIFY = 'verify-token-ficticio-de-teste-4b2d';

    public static function configurar(): void
    {
        config(['whatsapp.webhook.app_secret' => self::SECRET, 'whatsapp.webhook.verify_token' => self::VERIFY, 'whatsapp.webhook.rate_per_minute' => 1000, 'queue.default' => 'sync']);
        // O ambiente do contêiner define QUEUE_CONNECTION=database; nos testes o job roda inline (sync) no commit do POST.
    }

    public static function wamid(): string
    {
        return 'wamid.'.strtoupper(bin2hex(random_bytes(10)));
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public static function status(string $wamid, string $status, ?int $ts = null, array $extra = []): array
    {
        return array_merge(['id' => $wamid, 'status' => $status, 'timestamp' => (string) ($ts ?? time()), 'recipient_id' => '5585999990000'], $extra);
    }

    /** @param  list<mixed>  $statuses */
    public static function body(string $phoneNumberId, array $statuses): string
    {
        return (string) json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => '123456789', 'changes' => [['field' => 'messages', 'value' => [
            'messaging_product' => 'whatsapp',
            'metadata' => ['display_phone_number' => '558599990000', 'phone_number_id' => $phoneNumberId],
            'statuses' => $statuses,
        ]]]]]]);
    }

    public static function sign(string $body, string $secret = self::SECRET): string
    {
        return 'sha256='.hash_hmac('sha256', $body, $secret);
    }

    /**
     * POST com o corpo bruto; $assinatura: 'auto' assina com o segredo certo, null omite o cabecalho.
     *
     * @return TestResponse<Response>
     */
    public static function post(string $body, ?string $assinatura = 'auto'): TestResponse
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if ($assinatura !== null) {
            $server['HTTP_X_HUB_SIGNATURE_256'] = $assinatura === 'auto' ? self::sign($body) : $assinatura;
        }

        return test()->call('POST', '/webhooks/whatsapp', [], [], [], $server, $body);
    }

    /**
     * @param  list<mixed>  $statuses
     * @return TestResponse<Response>
     */
    public static function enviar(string $phoneNumberId, array $statuses): TestResponse
    {
        return self::post(self::body($phoneNumberId, $statuses));
    }

    /**
     * Mensagem sintetica da loja (com conta, template e cliente).
     *
     * @return array{account: WhatsAppAccount, id: int, wamid: string, customer: int, template: int}
     */
    public static function mensagem(int $loja, ?string $wamid = null, string $status = 'sent'): array
    {
        $conta = WhatsAppFixture::conta($loja);
        $template = WhatsAppFixture::template($conta);
        $cliente = CustomerFixture::criar($loja);
        $wamid ??= self::wamid();
        $id = RlsFixture::em($loja, fn () => (int) DB::table('whatsapp_messages')->insertGetId([
            'store_id' => $loja, 'customer_id' => $cliente->id, 'template_id' => $template->id, 'kind' => 'quote_ready',
            'to_phone' => '+5585999990000', 'idempotency_key' => 'wh-'.bin2hex(random_bytes(8)), 'status' => $status, 'wamid' => $wamid, 'sent_at' => now(),
        ]));

        return ['account' => $conta, 'id' => $id, 'wamid' => $wamid, 'customer' => $cliente->id, 'template' => $template->id];
    }

    public static function msg(int $loja, int $id): object
    {
        return RlsFixture::em($loja, fn () => DB::table('whatsapp_messages')->where('id', $id)->first());
    }

    /** @return list<object> eventos do webhook por dedup/wamid, lidos pelo dono por cima da RLS (inclui orfaos). */
    public static function eventosPorWamid(string $wamid): array
    {
        return self::comoDono(fn ($c) => $c->table('whatsapp_webhook_events')->where('payload->id', $wamid)->orderBy('id')->get()->all());
    }

    /**
     * @template T
     *
     * @param  Closure(Connection): T  $fn
     * @return T
     */
    public static function comoDono(Closure $fn): mixed
    {
        // Mesma guarda dos outros testes do dono: no servico app a credencial nao existe; roda no servico platform.
        if (! PlatformFixture::donoDisponivel()) {
            test()->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
        }
        $conn = PlatformConnection::get();
        $conn->beginTransaction();
        try {
            $conn->statement('ALTER TABLE whatsapp_webhook_events NO FORCE ROW LEVEL SECURITY');

            return $fn($conn);
        } finally {
            $conn->rollBack();
        }
    }
}
