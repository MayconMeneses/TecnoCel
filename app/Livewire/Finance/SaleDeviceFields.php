<?php

namespace App\Livewire\Finance;

/** Campos do aparelho celular na venda avulsa (D-50). So guarda o que foi digitado; quem valida e a Action. */
trait SaleDeviceFields
{
    public string $deviceBrand = '';

    public string $deviceModel = '';

    public string $deviceCondition = '';

    public string $deviceImei = '';

    public string $deviceColor = '';

    public string $deviceStorage = '';

    /** @return array{brand: string, model: string, condition: string, imei: string, color: string, storage: string} */
    private function device(): array
    {
        return [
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
        $this->reset('deviceBrand', 'deviceModel', 'deviceCondition', 'deviceImei', 'deviceColor', 'deviceStorage');
    }
}
