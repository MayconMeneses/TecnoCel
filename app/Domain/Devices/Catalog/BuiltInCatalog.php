<?php

namespace App\Domain\Devices\Catalog;

use App\Domain\Devices\Catalog\Brands\Apple;
use App\Domain\Devices\Catalog\Brands\Motorola;
use App\Domain\Devices\Catalog\Brands\OtherBrands;
use App\Domain\Devices\Catalog\Brands\Samsung;
use App\Domain\Devices\Catalog\Brands\Xiaomi;
use App\Domain\Devices\Enums\DeviceType;

/**
 * Lista pronta de marcas, modelos e capacidades (D-61), igual para todas as lojas e mantida no codigo. Dados PROVAVEIS
 * (fichas de fabricantes e lojas, ver docs/research/DEVICE_CATALOG.md): a loja corrige e completa pela propria tela.
 */
final class BuiltInCatalog
{
    /** @var array<string, array<string, array<string, list<string>>>>|null tipo => marca => modelo => capacidades */
    private static ?array $lista = null;

    /** @return array<string, array<string, list<string>>> marca => modelo => capacidades ("128 GB", "1 TB") */
    public static function of(DeviceType $tipo): array
    {
        return self::all()[$tipo->value] ?? [];
    }

    /** Capacidade em GB escrita como na tela: 64 => "64 GB", 1024 => "1 TB". */
    public static function storageLabel(int $gb): string
    {
        return $gb >= 1024 && $gb % 1024 === 0 ? intdiv($gb, 1024).' TB' : $gb.' GB';
    }

    /** @return array<string, array<string, array<string, list<string>>>> */
    private static function all(): array
    {
        if (self::$lista !== null) {
            return self::$lista;
        }
        $porMarca = [
            Samsung::BRAND => Samsung::models(),
            Apple::BRAND => Apple::models(),
            Motorola::BRAND => Motorola::models(),
            Xiaomi::BRAND => Xiaomi::models(),
            ...OtherBrands::brands(),
        ];
        $lista = [];
        foreach ($porMarca as $marca => $tipos) {
            foreach ($tipos as $tipo => $modelos) {
                $lista[$tipo][$marca] = array_map(fn (array $gbs): array => array_map(self::storageLabel(...), $gbs), $modelos);
            }
        }

        return self::$lista = $lista;
    }
}
