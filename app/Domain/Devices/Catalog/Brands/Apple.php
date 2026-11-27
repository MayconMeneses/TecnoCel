<?php

namespace App\Domain\Devices\Catalog\Brands;

/** Lista pronta (D-61): Apple. Capacidades em GB (1024 = 1 TB). Fonte e data em docs/research/DEVICE_CATALOG.md. */
final class Apple
{
    public const BRAND = 'Apple';

    /** @return array<string, array<string, list<int>>> */
    public static function models(): array
    {
        return [
            'phone' => [
                'iPhone XR' => [64, 128, 256],
                'iPhone 11' => [64, 128, 256],
                'iPhone 11 Pro' => [64, 256, 512],
                'iPhone 11 Pro Max' => [64, 256, 512],
                'iPhone SE (2ª geração)' => [64, 128, 256],
                'iPhone 12 mini' => [64, 128, 256],
                'iPhone 12' => [64, 128, 256],
                'iPhone 12 Pro' => [128, 256, 512],
                'iPhone 12 Pro Max' => [128, 256, 512],
                'iPhone 13 mini' => [128, 256, 512],
                'iPhone 13' => [128, 256, 512],
                'iPhone 13 Pro' => [128, 256, 512, 1024],
                'iPhone 13 Pro Max' => [128, 256, 512, 1024],
                'iPhone SE (3ª geração)' => [64, 128, 256],
                'iPhone 14' => [128, 256, 512],
                'iPhone 14 Plus' => [128, 256, 512],
                'iPhone 14 Pro' => [128, 256, 512, 1024],
                'iPhone 14 Pro Max' => [128, 256, 512, 1024],
                'iPhone 15' => [128, 256, 512],
                'iPhone 15 Plus' => [128, 256, 512],
                'iPhone 15 Pro' => [128, 256, 512, 1024],
                'iPhone 15 Pro Max' => [256, 512, 1024],
                'iPhone 16e' => [128, 256, 512],
                'iPhone 16' => [128, 256, 512],
                'iPhone 16 Plus' => [128, 256, 512],
                'iPhone 16 Pro' => [128, 256, 512, 1024],
                'iPhone 16 Pro Max' => [256, 512, 1024],
                'iPhone 17' => [256, 512],
                'iPhone Air' => [256, 512, 1024],
                'iPhone 17 Pro' => [256, 512, 1024],
                'iPhone 17 Pro Max' => [256, 512, 1024, 2048],
            ],
            'tablet' => [
                'iPad (9ª geração)' => [64, 256],
                'iPad (10ª geração)' => [64, 256],
                'iPad (A16)' => [128, 256, 512],
                'iPad Air (M2)' => [128, 256, 512, 1024],
                'iPad Air (M3)' => [128, 256, 512, 1024],
                'iPad mini (A17 Pro)' => [128, 256, 512],
                'iPad Pro (M4)' => [256, 512, 1024, 2048],
            ],
            'watch' => [
                'Apple Watch SE (2ª geração)' => [],
                'Apple Watch Series 9' => [],
                'Apple Watch Series 10' => [],
                'Apple Watch Series 11' => [],
                'Apple Watch Ultra 2' => [],
            ],
            'audio' => [
                'AirPods (4ª geração)' => [],
                'AirPods Pro (2ª geração)' => [],
                'AirPods Pro 3' => [],
                'AirPods Max' => [],
            ],
        ];
    }
}
