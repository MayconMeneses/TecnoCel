<?php

namespace App\Domain\Devices\Catalog\Brands;

/** Lista pronta (D-61): Samsung. Capacidades em GB (1024 = 1 TB). Fonte e data em docs/research/DEVICE_CATALOG.md. */
final class Samsung
{
    public const BRAND = 'Samsung';

    /** @return array<string, array<string, list<int>>> */
    public static function models(): array
    {
        return [
            'phone' => [
                'Galaxy A05' => [64, 128],
                'Galaxy A05s' => [64, 128],
                'Galaxy A06' => [64, 128],
                'Galaxy A07' => [64, 128, 256],
                'Galaxy A14' => [64, 128],
                'Galaxy A15' => [128, 256],
                'Galaxy A15 5G' => [128, 256],
                'Galaxy A16' => [128, 256],
                'Galaxy A16 5G' => [128, 256],
                'Galaxy A17 5G' => [128, 256],
                'Galaxy A24' => [128],
                'Galaxy A25 5G' => [128, 256],
                'Galaxy A26 5G' => [128, 256],
                'Galaxy A34 5G' => [128, 256],
                'Galaxy A35 5G' => [128, 256],
                'Galaxy A36 5G' => [128, 256],
                'Galaxy A54 5G' => [128, 256],
                'Galaxy A55 5G' => [128, 256],
                'Galaxy A56 5G' => [128, 256],
                'Galaxy S23' => [128, 256, 512],
                'Galaxy S23 FE' => [128, 256],
                'Galaxy S24' => [128, 256, 512],
                'Galaxy S24+' => [256, 512],
                'Galaxy S24 Ultra' => [256, 512, 1024],
                'Galaxy S24 FE' => [128, 256, 512],
                'Galaxy S25' => [128, 256, 512],
                'Galaxy S25+' => [256, 512],
                'Galaxy S25 Ultra' => [256, 512, 1024],
                'Galaxy S25 Edge' => [256, 512],
                'Galaxy S25 FE' => [128, 256, 512],
                'Galaxy Z Flip6' => [256, 512],
                'Galaxy Z Fold6' => [256, 512, 1024],
                'Galaxy Z Flip7' => [256, 512],
                'Galaxy Z Fold7' => [256, 512, 1024],
            ],
            'tablet' => [
                'Galaxy Tab A9' => [64, 128],
                'Galaxy Tab A9+' => [64, 128],
                'Galaxy Tab S9 FE' => [128, 256],
                'Galaxy Tab S10 FE' => [128, 256],
            ],
            'watch' => [
                'Galaxy Watch6' => [],
                'Galaxy Watch7' => [],
                'Galaxy Watch8' => [],
                'Galaxy Watch Ultra' => [],
                'Galaxy Fit3' => [],
            ],
            'audio' => [
                'Galaxy Buds FE' => [],
                'Galaxy Buds3' => [],
                'Galaxy Buds3 Pro' => [],
            ],
        ];
    }
}
