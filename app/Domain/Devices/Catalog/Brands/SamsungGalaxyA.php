<?php

namespace App\Domain\Devices\Catalog\Brands;

/**
 * Lista pronta (D-61): Samsung Galaxy A, de 2019 (A10, A20, A30) ate a geracao de 2026 (A07 a A57, A08 e A18).
 * Capacidades em GB conforme a Wikipedia (atualizacao de 2026-11-28; A37 e A57 conferidos no site da Samsung Brasil).
 * Fontes em docs/research/DEVICE_CATALOG.md.
 */
final class SamsungGalaxyA
{
    /** @return array<string, list<int>> modelo => capacidades */
    public static function phones(): array
    {
        return [
            'Galaxy A01 Core' => [16, 32],
            'Galaxy A01' => [16, 32],
            'Galaxy A02' => [32],
            'Galaxy A02s' => [32, 64],
            'Galaxy A03 Core' => [32],
            'Galaxy A03' => [32, 64, 128],
            'Galaxy A03s' => [32, 64],
            'Galaxy A04e' => [32, 64, 128],
            'Galaxy A04' => [32, 64, 128],
            'Galaxy A04s' => [32, 64, 128],
            'Galaxy A05' => [64, 128],
            'Galaxy A05s' => [64, 128],
            'Galaxy A06' => [64, 128],
            'Galaxy A06 5G' => [64, 128],
            'Galaxy A07' => [64, 128, 256],
            'Galaxy A07 5G' => [64, 128, 256],
            'Galaxy A08' => [64, 128, 256],
            'Galaxy A10' => [32],
            'Galaxy A10s' => [32],
            'Galaxy A11' => [32],
            'Galaxy A12' => [32, 64, 128],
            'Galaxy A13' => [32, 64, 128],
            'Galaxy A13 5G' => [64, 128],
            'Galaxy A14' => [64, 128],
            'Galaxy A14 5G' => [64, 128],
            'Galaxy A15' => [128, 256],
            'Galaxy A15 5G' => [128, 256],
            'Galaxy A16' => [128, 256],
            'Galaxy A16 5G' => [128, 256],
            'Galaxy A17' => [128, 256],
            'Galaxy A17 5G' => [128, 256],
            'Galaxy A18' => [64, 128, 256],
            'Galaxy A20' => [32],
            'Galaxy A20s' => [32, 64],
            'Galaxy A21s' => [32, 64, 128],
            'Galaxy A22' => [64, 128],
            'Galaxy A22 5G' => [64, 128],
            'Galaxy A23' => [64, 128],
            'Galaxy A23 5G' => [64, 128],
            'Galaxy A24' => [128],
            'Galaxy A25 5G' => [128, 256],
            'Galaxy A26 5G' => [128, 256],
            'Galaxy A27 5G' => [128, 256],
            'Galaxy A30' => [32, 64],
            'Galaxy A30s' => [32, 64, 128],
            'Galaxy A31' => [64, 128],
            'Galaxy A32' => [64, 128],
            'Galaxy A32 5G' => [64, 128],
            'Galaxy A33 5G' => [128, 256],
            'Galaxy A34 5G' => [128, 256],
            'Galaxy A35 5G' => [128, 256],
            'Galaxy A36 5G' => [128, 256],
            'Galaxy A37 5G' => [128, 256],
            'Galaxy A50' => [64, 128],
            'Galaxy A50s' => [64, 128],
            'Galaxy A51' => [64, 128],
            'Galaxy A52' => [128, 256],
            'Galaxy A52 5G' => [128, 256],
            'Galaxy A52s 5G' => [128, 256],
            'Galaxy A53 5G' => [128, 256],
            'Galaxy A54 5G' => [128, 256],
            'Galaxy A55 5G' => [128, 256],
            'Galaxy A56 5G' => [128, 256],
            'Galaxy A57 5G' => [128, 256, 512],
            'Galaxy A70' => [128],
            'Galaxy A71' => [128],
            'Galaxy A72' => [128, 256],
            'Galaxy A73 5G' => [128, 256],
            'Galaxy A80' => [128],
        ];
    }
}
