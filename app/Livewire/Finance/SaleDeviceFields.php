<?php

namespace App\Livewire\Finance;

use App\Livewire\Devices\PicksDevice;

/**
 * Campos do aparelho na venda avulsa e no cadastro do estoque (D-50), com a escolha de tipo, marca, modelo e
 * armazenamento da D-61. So guarda o que foi escolhido ou digitado; quem valida e a Action.
 */
trait SaleDeviceFields
{
    use PicksDevice;

    public string $deviceBrand = '';

    public string $deviceModel = '';

    public string $deviceCondition = '';

    public string $deviceImei = '';

    public string $deviceColor = '';

    public string $deviceStorage = '';

    /** @return array{brand: string, model: string, storage: string, imei: string} */
    protected function deviceFields(): array
    {
        return ['brand' => 'deviceBrand', 'model' => 'deviceModel', 'storage' => 'deviceStorage', 'imei' => 'deviceImei'];
    }

    /** @return array{type: string, brand: string, model: string, condition: string, imei: string, color: string, storage: string} */
    private function device(): array
    {
        return [
            'type' => $this->deviceType,
            'brand' => $this->deviceBrand,
            'model' => $this->deviceModel,
            'condition' => $this->deviceCondition,
            'imei' => $this->deviceImei,
            'color' => $this->deviceColor,
            'storage' => $this->deviceStorage,
        ];
    }

    private function resetDevice(): void
    {
        $this->reset('deviceType', 'deviceSearch', 'deviceBrand', 'deviceModel', 'deviceCondition', 'deviceImei', 'deviceColor', 'deviceStorage');
    }
}
