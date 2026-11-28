<?php

namespace App\Domain\Devices\Catalog\Brands;

/**
 * Lista pronta (D-61): Samsung. Capacidades em GB (1024 = 1 TB). Galaxy A em SamsungGalaxyA; aqui S (S10 ao S26), Note e
 * os dobraveis Z (Flip3/Fold3 ao Flip8/Fold8), atualizacao de 2026-11-28 (Wikipedia e Samsung Brasil). Note10 e Note20
 * sem capacidade confirmada: a loja digita. Fontes em docs/research/DEVICE_CATALOG.md.
 */
final class Samsung
{
    public const BRAND = 'Samsung';

    /** @return array<string, array<string, list<int>>> */
    public static function models(): array
    {
        return [
            'phone' => [
                ...SamsungGalaxyA::phones(),
                'Galaxy S10e' => [128, 256],
                'Galaxy S10' => [128, 512],
                'Galaxy S10+' => [128, 512, 1024],
                'Galaxy S10 Lite' => [128],
                'Galaxy Note10' => [],
                'Galaxy Note10+' => [],
                'Galaxy S20' => [128],
                'Galaxy S20+' => [128, 256, 512],
                'Galaxy S20 Ultra' => [128, 256, 512],
                'Galaxy S20 FE' => [128, 256],
                'Galaxy Note20' => [],
                'Galaxy Note20 Ultra' => [],
                'Galaxy S21' => [128, 256],
                'Galaxy S21+' => [128, 256],
                'Galaxy S21 Ultra' => [128, 256, 512],
                'Galaxy S21 FE' => [128, 256],
                'Galaxy S22' => [128, 256],
                'Galaxy S22+' => [128, 256],
                'Galaxy S22 Ultra' => [128, 256, 512, 1024],
                'Galaxy S23' => [128, 256, 512],
                'Galaxy S23+' => [128, 256, 512],
                'Galaxy S23 Ultra' => [256, 512, 1024],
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
                'Galaxy S26' => [256, 512],
                'Galaxy S26+' => [256, 512],
                'Galaxy S26 Ultra' => [256, 512, 1024],
                'Galaxy S26 FE' => [128, 256, 512],
                'Galaxy Z Flip3' => [128, 256],
                'Galaxy Z Fold3' => [256, 512],
                'Galaxy Z Flip4' => [128, 256, 512],
                'Galaxy Z Fold4' => [256, 512, 1024],
                'Galaxy Z Flip5' => [256, 512],
                'Galaxy Z Fold5' => [256, 512, 1024],
                'Galaxy Z Flip6' => [256, 512],
                'Galaxy Z Fold6' => [256, 512, 1024],
                'Galaxy Z Flip7' => [256, 512],
                'Galaxy Z Flip7 FE' => [128, 256],
                'Galaxy Z Fold7' => [256, 512, 1024],
                'Galaxy Z TriFold' => [512, 1024],
                'Galaxy Z Flip8' => [256, 512],
                'Galaxy Z Fold8' => [256, 512, 1024],
                'Galaxy Z Fold8 Ultra' => [256, 512, 1024],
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
