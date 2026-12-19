<?php

namespace App\Domain\Licensing\Data;

/**
 * Resumo da mensalidade vindo do Master (tecnocel.billingSummary, D-86): conferido campo a campo, ou o codigo curto
 * da falha. Datas em milissegundos e valor em centavos, como o Master manda; a conversao fica para quem grava.
 */
final readonly class BillingFetch
{
    private function __construct(
        public ?string $status,
        public bool $blocked,
        public int $amountCents,
        public string $planKey,
        public string $planName,
        public ?int $periodEndMs,
        public ?int $pastDueSinceMs,
        public ?int $graceEndsAtMs,
        public bool $autoBilling,
        public ?string $failure,
    ) {}

    public static function ok(string $status, bool $blocked, int $amountCents, string $planKey, string $planName,
        ?int $periodEndMs, ?int $pastDueSinceMs, ?int $graceEndsAtMs, bool $autoBilling): self
    {
        return new self($status, $blocked, $amountCents, $planKey, $planName, $periodEndMs, $pastDueSinceMs, $graceEndsAtMs, $autoBilling, null);
    }

    public static function failed(string $codigo): self
    {
        return new self(null, false, 0, '', '', null, null, null, false, $codigo);
    }

    /** Confere o "result.data" do Master; o que nao bate vira bad_response, sem guardar o conteudo. */
    public static function read(mixed $d): self
    {
        $ms = fn (mixed $v): bool => $v === null || (is_int($v) && $v >= 0);
        if (! is_array($d)
            || ! is_string($d['status'] ?? null) || preg_match('/^[a-z_]{1,30}$/', $d['status']) !== 1
            || ! is_bool($d['blocked'] ?? null) || ! is_bool($d['autoBilling'] ?? null)
            || ! is_int($d['amountCents'] ?? null) || $d['amountCents'] < 0 || $d['amountCents'] > 1_000_000_000
            || ! is_string($d['planKey'] ?? null) || preg_match('/^[a-z0-9_]{1,40}$/', $d['planKey']) !== 1
            || ! is_string($d['planName'] ?? null) || mb_strlen($d['planName']) > 80 || preg_match('/[\x00-\x1F\x7F]/u', $d['planName']) === 1
            || ! is_int($d['currentPeriodEnd'] ?? null) || ! $ms($d['currentPeriodEnd'])
            || ! array_key_exists('pastDueSince', $d) || ! $ms($d['pastDueSince'])
            || ! array_key_exists('graceEndsAt', $d) || ! $ms($d['graceEndsAt'])) {
            return self::failed('bad_response');
        }

        return self::ok($d['status'], $d['blocked'], $d['amountCents'], $d['planKey'], $d['planName'],
            $d['currentPeriodEnd'], $d['pastDueSince'], $d['graceEndsAt'], $d['autoBilling']);
    }

    public function succeeded(): bool
    {
        return $this->failure === null;
    }
}
