<?php

namespace App\Livewire\Devices;

use App\Domain\Devices\Catalog\DeviceCatalog;
use App\Domain\Devices\Enums\DeviceType;

/**
 * Escolha do aparelho na tela (D-61): tipo, pesquisa por marca e modelo, listas de marca e modelo e as capacidades do
 * modelo escolhido. So preenche os campos de texto do formulario (o catalogo so sugere); quem valida e grava e a
 * Action. Cada tela diz em deviceFields() como se chamam os seus campos de marca, modelo, armazenamento e IMEI.
 */
trait PicksDevice
{
    public string $deviceType = 'phone';

    public string $deviceSearch = '';

    /** @return array{brand: string, model: string, storage: string, imei: string} nomes das propriedades da tela */
    abstract protected function deviceFields(): array;

    /**
     * Escolhe o resultado da pesquisa pela chave dele (hash de marca e modelo). A lista e refeita no servidor e so um
     * item dela pode ser escolhido: se o texto pesquisado mudou e o item nao esta mais na lista, nada e preenchido.
     */
    public function pickDevice(string $chave): void
    {
        $achado = null;
        foreach ($this->deviceResults() as $r) {
            if (hash_equals(self::deviceKey($r['brand'], $r['model']), $chave)) {
                $achado = $r;
            }
        }
        if ($achado === null) {
            return;
        }
        $campos = $this->deviceFields();
        $this->{$campos['brand']} = $achado['brand'];
        $this->{$campos['model']} = $achado['model'];
        $this->{$campos['storage']} = '';
        $this->deviceSearch = '';
    }

    /** "Voce quis dizer": troca a pesquisa pelo texto corrigido, refeito no servidor, e a lista mostra os modelos. */
    public function useDeviceSuggestion(): void
    {
        $sugestao = $this->deviceSuggestion();
        if ($sugestao !== null) {
            $this->deviceSearch = $sugestao;
        }
    }

    /** Trocar o tipo limpa marca, modelo e armazenamento; relogio e fone nao tem IMEI. */
    public function updatedDeviceType(): void
    {
        $campos = $this->deviceFields();
        $this->{$campos['brand']} = '';
        $this->{$campos['model']} = '';
        $this->{$campos['storage']} = '';
        $this->deviceSearch = '';
        if (! $this->deviceTypeEnum()->hasImei()) {
            $this->{$campos['imei']} = '';
        }
    }

    /** Chave do resultado na tela: estavel enquanto marca e modelo forem os mesmos. */
    public static function deviceKey(string $marca, string $modelo): string
    {
        return md5($marca.'|'.$modelo);
    }

    protected function deviceTypeEnum(): DeviceType
    {
        return DeviceType::orPhone($this->deviceType);
    }

    /**
     * Tudo que a parcial da escolha precisa para desenhar.
     *
     * @return array{types: list<DeviceType>, type: DeviceType, results: list<array{brand: string, model: string}>, brands: list<string>, models: list<string>, storages: list<string>, searching: bool, suggestion: string|null}
     */
    protected function devicePicker(): array
    {
        $catalogo = new DeviceCatalog;
        $tipo = $this->deviceTypeEnum();
        $campos = $this->deviceFields();
        $marca = (string) $this->{$campos['brand']};
        $modelo = (string) $this->{$campos['model']};

        return [
            'types' => DeviceType::cases(),
            'type' => $tipo,
            'results' => $this->deviceResults($catalogo),
            'brands' => $catalogo->brands($tipo),
            'models' => trim($marca) === '' ? [] : $catalogo->models($tipo, $marca),
            'storages' => trim($modelo) === '' ? [] : $catalogo->storages($tipo, $marca, $modelo),
            'searching' => mb_strlen(trim($this->deviceSearch)) >= 2,
            'suggestion' => $this->deviceSuggestion($catalogo),
        ];
    }

    private function deviceSuggestion(?DeviceCatalog $catalogo = null): ?string
    {
        if (mb_strlen(trim($this->deviceSearch)) < 2) {
            return null;
        }

        return ($catalogo ?? new DeviceCatalog)->suggest($this->deviceTypeEnum(), mb_substr($this->deviceSearch, 0, 60));
    }

    /** @return list<array{brand: string, model: string}> */
    private function deviceResults(?DeviceCatalog $catalogo = null): array
    {
        if (mb_strlen(trim($this->deviceSearch)) < 2) {
            return [];
        }

        return ($catalogo ?? new DeviceCatalog)->search($this->deviceTypeEnum(), mb_substr($this->deviceSearch, 0, 60));
    }
}
