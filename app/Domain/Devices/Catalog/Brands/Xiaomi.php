<?php

namespace App\Domain\Devices\Catalog\Brands;

/** Lista pronta (D-61): Xiaomi (Redmi e Poco entram como modelos da Xiaomi). Fonte em docs/research/DEVICE_CATALOG.md. */
final class Xiaomi
{
    public const BRAND = 'Xiaomi';

    /** @return array<string, array<string, list<int>>> */
    public static function models(): array
    {
        return [
            'phone' => [
                'Redmi A3' => [64, 128],
                'Redmi A5' => [64, 128],
                'Redmi 13C' => [128, 256],
                'Redmi 13' => [128, 256],
                'Redmi 14C' => [128, 256],
                'Redmi 15C' => [128, 256],
                'Redmi Note 13' => [128, 256],
                'Redmi Note 13 Pro' => [256, 512],
                'Redmi Note 13 Pro 5G' => [256, 512],
                'Redmi Note 14' => [128, 256],
                'Redmi Note 14 Pro' => [256, 512],
                'Redmi Note 14 Pro 5G' => [256, 512],
                'Redmi Note 14 Pro+ 5G' => [256, 512],
                'Poco M6 Pro' => [256, 512],
                'Poco X6 Pro' => [256, 512],
                'Poco X7' => [256, 512],
                'Poco X7 Pro' => [256, 512],
                'Poco F6' => [256, 512],
                'Poco F7' => [256, 512],
                'Xiaomi 14T' => [256, 512],
                'Xiaomi 15' => [256, 512],
                'Xiaomi 15T' => [256, 512],
            ],
            'tablet' => [
                'Redmi Pad SE' => [128, 256],
                'Redmi Pad Pro' => [128, 256],
                'Xiaomi Pad 6' => [128, 256],
            ],
            'watch' => [
                'Redmi Watch 5' => [],
                'Smart Band 9' => [],
                'Smart Band 10' => [],
            ],
            'audio' => [
                'Redmi Buds 6' => [],
            ],
        ];
    }
}
