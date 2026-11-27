<?php

namespace App\Domain\Devices\Catalog\Brands;

/** Lista pronta (D-61): Motorola. Capacidades em GB. Fonte e data em docs/research/DEVICE_CATALOG.md. */
final class Motorola
{
    public const BRAND = 'Motorola';

    /** @return array<string, array<string, list<int>>> */
    public static function models(): array
    {
        return [
            'phone' => [
                'Moto E13' => [64],
                'Moto E14' => [64],
                'Moto G04' => [128],
                'Moto G04s' => [128],
                'Moto G05' => [128, 256],
                'Moto G06' => [128, 256],
                'Moto G14' => [128],
                'Moto G15' => [128, 256],
                'Moto G24' => [128, 256],
                'Moto G24 Power' => [256],
                'Moto G34 5G' => [128, 256],
                'Moto G35 5G' => [128, 256],
                'Moto G54 5G' => [128, 256],
                'Moto G55 5G' => [256],
                'Moto G56 5G' => [256],
                'Moto G64 5G' => [256],
                'Moto G73 5G' => [256],
                'Moto G75 5G' => [256],
                'Moto G84 5G' => [256],
                'Moto G85 5G' => [256],
                'Moto G86 5G' => [256, 512],
                'Edge 40 Neo' => [256],
                'Edge 50 Fusion' => [256],
                'Edge 50 Neo' => [256],
                'Edge 50 Pro' => [256, 512],
                'Edge 60 Fusion' => [256],
                'Edge 60' => [512],
                'Edge 60 Pro' => [512],
                'Razr 50' => [256],
                'Razr 50 Ultra' => [512],
            ],
            'tablet' => [
                'Moto Tab G62' => [64],
                'Moto Tab G70' => [64, 128],
            ],
            'audio' => [
                'Moto Buds' => [],
                'Moto Buds+' => [],
            ],
        ];
    }
}
