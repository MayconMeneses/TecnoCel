<?php

namespace App\Domain\Licensing\Data;

/** Resposta de uma mutation tRPC do Master: codigo HTTP (0 = sem resposta) e result.data quando veio 200 com objeto. */
final readonly class MasterReply
{
    /** @param  array<string, mixed>|null  $data */
    public function __construct(public int $status, public ?array $data = null) {}

    public function ok(): bool
    {
        return $this->status === 200 && $this->data !== null;
    }
}
