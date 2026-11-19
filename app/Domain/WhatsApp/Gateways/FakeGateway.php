<?php

namespace App\Domain\WhatsApp\Gateways;

use App\Domain\WhatsApp\Contracts\WhatsAppGateway;
use App\Domain\WhatsApp\Data\SendResult;
use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Enums\FailureKind;
use App\Domain\WhatsApp\Models\WhatsAppAccount;

/**
 * Gateway de desenvolvimento e testes (D-09): nunca sai para a rede. Registra os envios em memoria e simula
 * respostas e erros por codigo da Cloud API. Nao guarda token.
 */
final class FakeGateway implements WhatsAppGateway
{
    /** @var list<array{phone_number_id: string, to: string, template: string, language: string, parameters: list<string>}> */
    private array $sent = [];

    /** @var list<SendResult> */
    private array $scripted = [];

    private int $sequence = 0;

    public function send(WhatsAppAccount $account, TemplateMessage $message): SendResult
    {
        $this->sent[] = [
            'phone_number_id' => $account->phone_number_id,
            'to' => $message->toPhone,
            'template' => $message->templateName,
            'language' => $message->language,
            'parameters' => $message->bodyParameters,
        ];
        if ($this->scripted !== []) {
            return array_shift($this->scripted);
        }

        // Unico entre execucoes (como o da Meta): o banco tem indice unico de wamid e guarda envios anteriores.
        return SendResult::accepted('wamid.FAKE'.bin2hex(random_bytes(8)).'.'.++$this->sequence);
    }

    /** Proximo envio falha com o codigo da Cloud API (classificado pela mesma tabela do gateway real). */
    public function failNextWithCode(int $code, ?int $httpStatus = 400): self
    {
        $this->scripted[] = SendResult::failed(ErrorClassifier::classify($httpStatus, $code), (string) $code, 'Falha simulada (codigo '.$code.').');

        return $this;
    }

    public function failNextWithNetworkError(): self
    {
        $this->scripted[] = SendResult::failed(FailureKind::Transient, 'network', 'Falha de rede simulada.');

        return $this;
    }

    /** @return list<array{phone_number_id: string, to: string, template: string, language: string, parameters: list<string>}> */
    public function sent(): array
    {
        return $this->sent;
    }

    public function reset(): void
    {
        $this->sent = [];
        $this->scripted = [];
        $this->sequence = 0;
    }
}
