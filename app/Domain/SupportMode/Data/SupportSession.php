<?php

namespace App\Domain\SupportMode\Data;

use Illuminate\Contracts\Session\Session;

/**
 * Sessao de suporte guardada na sessao do navegador (so o servidor le). O modo vale so o que o checkSession do Master
 * disse por ultimo (PLATFORM_API.md 2); qualquer valor estranho vira "leitura". A chave da loja nunca fica aqui.
 */
final readonly class SupportSession
{
    public const KEY = 'support_mode';

    public function __construct(
        public int $localId,
        public int $masterId,
        public int $storeId,
        public string $adminEmail,
        public int $expiresAtMs,
        public string $mode = 'leitura',
        public int $checkedAt = 0,
    ) {}

    public static function from(Session $sessao): ?self
    {
        $d = $sessao->get(self::KEY);
        if (! is_array($d) || ! is_int($d['local'] ?? null) || ! is_int($d['master'] ?? null) || ! is_int($d['store'] ?? null)
            || ! is_string($d['email'] ?? null) || ! is_int($d['expires'] ?? null) || ! is_int($d['checked'] ?? null)) {
            return null;
        }

        return new self($d['local'], $d['master'], $d['store'], $d['email'], $d['expires'], ($d['mode'] ?? null) === 'alteracao' ? 'alteracao' : 'leitura', $d['checked']);
    }

    public function save(Session $sessao): void
    {
        $sessao->put(self::KEY, ['local' => $this->localId, 'master' => $this->masterId, 'store' => $this->storeId,
            'email' => $this->adminEmail, 'expires' => $this->expiresAtMs, 'mode' => $this->mode, 'checked' => $this->checkedAt]);
    }

    public function checked(string $mode, int $agora): self
    {
        return new self($this->localId, $this->masterId, $this->storeId, $this->adminEmail, $this->expiresAtMs, $mode === 'alteracao' ? 'alteracao' : 'leitura', $agora);
    }

    public function canWrite(): bool
    {
        return $this->mode === 'alteracao';
    }
}
