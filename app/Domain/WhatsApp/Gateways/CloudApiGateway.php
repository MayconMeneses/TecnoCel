<?php

namespace App\Domain\WhatsApp\Gateways;

use App\Domain\WhatsApp\Contracts\WhatsAppGateway;
use App\Domain\WhatsApp\Data\SendResult;
use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Enums\FailureKind;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cliente da Cloud API: POST /{versao}/{phone_number_id}/messages com mensagem de template.
 * Timeout curto, sem retentativa propria (a politica de repeticao e do job). Token so no cabecalho Authorization;
 * erro devolvido tem texto fixo e codigo, nunca o corpo da resposta nem o token.
 * Falha de conexao e tratada como transitoria sem expor a excecao (a mensagem da excecao pode carregar a URL).
 */
final class CloudApiGateway implements WhatsAppGateway
{
    public function send(WhatsAppAccount $account, TemplateMessage $message): SendResult
    {
        $url = rtrim((string) config('whatsapp.graph_url'), '/').'/'.config('whatsapp.graph_version').'/'.$account->phone_number_id.'/messages';

        try {
            $response = Http::withToken($account->access_token)
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('whatsapp.timeout_seconds'))
                ->connectTimeout((int) config('whatsapp.connect_timeout_seconds'))
                ->withoutRedirecting() // TM-07: redirecionamento nunca leva a chamada (e o token) para outro host
                ->post($url, $this->body($message));
        } catch (Throwable) {
            return SendResult::failed(FailureKind::Transient, 'network', 'Falha de rede ao chamar a Cloud API.');
        }

        if ($response->successful()) {
            $wamid = $response->json('messages.0.id');
            if (is_string($wamid) && $wamid !== '') {
                return SendResult::accepted($wamid);
            }

            return SendResult::failed(FailureKind::Unknown, 'invalid_response', 'Resposta da Cloud API sem identificador da mensagem.');
        }

        $code = $response->json('error.code');
        $code = is_int($code) ? $code : (is_string($code) && ctype_digit($code) ? (int) $code : null);
        $kind = ErrorClassifier::classify($response->status(), $code);

        return SendResult::failed($kind, $code === null ? 'http_'.$response->status() : (string) $code, 'Falha da Cloud API (HTTP '.$response->status().($code === null ? '' : ', codigo '.$code).').');
    }

    /** @return array<string, mixed> */
    private function body(TemplateMessage $message): array
    {
        $template = ['name' => $message->templateName, 'language' => ['code' => $message->language]];
        if ($message->bodyParameters !== []) {
            $template['components'] = [[
                'type' => 'body',
                'parameters' => array_map(fn (string $valor): array => ['type' => 'text', 'text' => $valor], $message->bodyParameters),
            ]];
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => ltrim($message->toPhone, '+'),
            'type' => 'template',
            'template' => $template,
        ];
    }
}
