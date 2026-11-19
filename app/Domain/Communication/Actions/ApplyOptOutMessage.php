<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\ConsentChecker;
use App\Domain\Communication\Enums\ConsentPurpose;
use App\Domain\Communication\Enums\ConsentSource;
use App\Domain\Communication\Models\CommunicationConsent;
use App\Domain\Customers\Models\Customer;
use Illuminate\Support\Carbon;
use Normalizer;

/**
 * Opt-out pelo WhatsApp (lote 4.1, G4-07, docs/WHATSAPP_INTEGRATION.md secao 6): mensagem do cliente que e so uma das
 * palavras configuradas (sem acento, pontuacao ou caixa) revoga as duas finalidades na hora e cancela o pos-venda
 * pendente. O cliente e achado pelo WhatsApp E.164 dentro da loja do contexto; numero desconhecido e ignorado.
 * Roda no job do webhook, ja dentro do contexto da loja. Devolve quantos clientes foram revogados.
 */
class ApplyOptOutMessage
{
    public function __construct(private readonly CancelPendingFollowUps $cancelar) {}

    /** @param  array<string, mixed>  $payload  evento "message" ja limpo pelo PayloadParser */
    public function handle(array $payload): int
    {
        $de = is_string($payload['from'] ?? null) ? preg_replace('/\D+/', '', $payload['from']) : '';
        $texto = is_string($payload['text'] ?? null) ? $payload['text'] : '';
        if ($de === '' || ! self::isOptOut($texto)) {
            return 0;
        }
        $clientes = Customer::query()->where('whatsapp_phone', '+'.$de)->whereNull('anonymized_at')->get();
        foreach ($clientes as $cliente) {
            foreach (ConsentPurpose::cases() as $finalidade) {
                if (ConsentChecker::current($cliente->id, $finalidade)?->status !== 'revoked') {
                    (new CommunicationConsent)->forceFill([
                        'store_id' => $cliente->store_id, 'customer_id' => $cliente->id, 'channel' => 'whatsapp',
                        'purpose' => $finalidade, 'status' => 'revoked', 'source' => ConsentSource::CustomerMessage,
                        'occurred_at' => Carbon::now(),
                    ])->save();
                }
            }
            $this->cancelar->handle($cliente->id, 'opt_out_cliente');
        }

        return $clientes->count();
    }

    public static function isOptOut(string $texto): bool
    {
        $palavras = array_map(fn (string $p): string => self::normalizar($p), (array) config('whatsapp.opt_out_keywords', []));

        return in_array(self::normalizar($texto), array_filter($palavras), true);
    }

    private static function normalizar(string $texto): string
    {
        $semAcento = (string) preg_replace('/\p{Mn}+/u', '', (string) Normalizer::normalize($texto, Normalizer::FORM_D));

        return mb_strtoupper(trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $semAcento)));
    }
}
