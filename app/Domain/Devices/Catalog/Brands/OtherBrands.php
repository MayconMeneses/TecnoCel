<?php

namespace App\Domain\Devices\Catalog\Brands;

/**
 * Lista pronta (D-61): Realme com modelos e as demais marcas so pelo nome (o modelo e digitado e a loja guarda).
 * Fonte e data em docs/research/DEVICE_CATALOG.md.
 */
final class OtherBrands
{
    /** @return array<string, array<string, array<string, list<int>>>> marca => tipo => modelo => capacidades */
    public static function brands(): array
    {
        return [
            'Realme' => ['phone' => [
                'Realme C53' => [128, 256],
                'Realme C61' => [128, 256],
                'Realme C65' => [128, 256],
                'Realme C67' => [256],
                'Realme C75' => [128, 256],
                'Realme Note 50' => [64, 128],
                'Realme Note 60' => [64, 128],
                'Realme 12 Pro+' => [256, 512],
            ]],
            'Asus' => ['phone' => []],
            'Honor' => ['phone' => [], 'watch' => []],
            'Huawei' => ['phone' => [], 'watch' => [], 'audio' => []],
            'Infinix' => ['phone' => []],
            'LG' => ['phone' => []],
            'Multilaser' => ['phone' => [], 'tablet' => []],
            'Nokia' => ['phone' => []],
            'Oppo' => ['phone' => []],
            'Positivo' => ['phone' => [], 'tablet' => []],
            'Lenovo' => ['tablet' => []],
            'Amazfit' => ['watch' => []],
            'JBL' => ['audio' => []],
            'Edifier' => ['audio' => []],
            'QCY' => ['audio' => []],
            'Sony' => ['audio' => []],
        ];
    }
}
