<?php

namespace App\Domain\ServiceOrders\Attachments;

/** Resultado do reprocessamento: bytes de um JPEG novo, sem metadados, com dimensoes e hash. */
final readonly class ProcessedImage
{
    public function __construct(
        public string $bytes,
        public int $width,
        public int $height,
        public string $sha256,
    ) {}

    public function size(): int
    {
        return strlen($this->bytes);
    }
}
