<?php

namespace App\Domain\WhatsApp\Webhook;

/**
 * Quebra o corpo do webhook (entry[].changes[].value) em eventos individuais, copiando so campos conhecidos.
 * Item invalido e descartado em silencio (o lote assinado continua valendo). A loja NUNCA vem do corpo:
 * so metadata.phone_number_id, que a funcao do banco resolve.
 */
final class PayloadParser
{
    private const STATUSES = ['sent', 'delivered', 'read', 'failed'];

    /**
     * @param  array<array-key, mixed>  $body
     * @return list<WebhookEvent>
     */
    public function parse(array $body): array
    {
        $eventos = [];
        foreach ($this->list($body['entry'] ?? null) as $entry) {
            foreach ($this->list($entry['changes'] ?? null) as $change) {
                $value = $change['value'] ?? null;
                $phone = is_array($value) && is_array($value['metadata'] ?? null) ? ($value['metadata']['phone_number_id'] ?? null) : null;
                if (! is_array($value) || ! is_string($phone) || preg_match('/^[0-9]{5,40}$/', $phone) !== 1) {
                    continue;
                }
                $achou = false;
                foreach ($this->list($value['statuses'] ?? null) as $s) {
                    $e = $this->status($phone, $s);
                    if ($e !== null) {
                        $eventos[] = $e;
                    }
                    $achou = true;
                }
                foreach ($this->list($value['messages'] ?? null) as $m) {
                    $e = $this->message($phone, $m);
                    if ($e !== null) {
                        $eventos[] = $e;
                    }
                    $achou = true;
                }
                if (! $achou) {
                    $field = is_string($change['field'] ?? null) ? substr($change['field'], 0, 60) : 'unknown';
                    $payload = ['field' => $field];
                    $eventos[] = new WebhookEvent($phone, 'other', hash('sha256', 'other|'.$phone.'|'.json_encode($value)), $payload);
                }
            }
        }

        return $eventos;
    }

    /** @return list<array<string, mixed>> */
    private function list(mixed $v): array
    {
        if (! is_array($v)) {
            return [];
        }

        return array_values(array_filter($v, 'is_array'));
    }

    /** @param  array<string, mixed>  $s */
    private function status(string $phone, array $s): ?WebhookEvent
    {
        $id = $s['id'] ?? null;
        $status = $s['status'] ?? null;
        $ts = $s['timestamp'] ?? null;
        if (! is_string($id) || preg_match('/^[A-Za-z0-9=_.\-]{5,100}$/', $id) !== 1
            || ! is_string($status) || ! in_array($status, self::STATUSES, true)
            || (! is_string($ts) && ! is_int($ts)) || preg_match('/^[0-9]{1,12}$/', (string) $ts) !== 1) {
            return null;
        }
        $payload = ['id' => $id, 'status' => $status, 'timestamp' => (string) $ts];
        if (is_string($s['recipient_id'] ?? null)) {
            $payload['recipient_id'] = substr($s['recipient_id'], 0, 40);
        }
        $erros = [];
        foreach (array_slice($this->list($s['errors'] ?? null), 0, 5) as $err) {
            $erros[] = [
                'code' => is_int($err['code'] ?? null) ? $err['code'] : null,
                'title' => is_string($err['title'] ?? null) ? mb_substr($err['title'], 0, 200) : null,
            ];
        }
        if ($erros !== []) {
            $payload['errors'] = $erros;
        }

        return new WebhookEvent($phone, 'status', hash('sha256', implode('|', ['status', $phone, $id, $status, (string) $ts])), $payload);
    }

    /** @param  array<string, mixed>  $m */
    private function message(string $phone, array $m): ?WebhookEvent
    {
        $id = $m['id'] ?? null;
        if (! is_string($id) || preg_match('/^[A-Za-z0-9=_.\-]{5,200}$/', $id) !== 1) {
            return null;
        }
        $payload = ['id' => $id, 'type' => is_string($m['type'] ?? null) ? substr($m['type'], 0, 30) : 'unknown'];
        if (is_string($m['timestamp'] ?? null)) {
            $payload['timestamp'] = substr($m['timestamp'], 0, 12);
        }
        if (is_string($m['from'] ?? null)) {
            $payload['from'] = substr($m['from'], 0, 40);
        }
        $texto = is_array($m['text'] ?? null) ? ($m['text']['body'] ?? null) : null;
        if (is_string($texto)) {
            $payload['text'] = mb_substr($texto, 0, 1000);
        }

        return new WebhookEvent($phone, 'message', hash('sha256', implode('|', ['message', $phone, $id])), $payload);
    }
}
