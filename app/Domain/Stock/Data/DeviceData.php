<?php

namespace App\Domain\Stock\Data;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Devices\StorageText;
use App\Domain\ServiceOrders\Imei;
use App\Domain\Stock\Enums\DeviceCondition;
use Illuminate\Validation\ValidationException;

/**
 * Dados do aparelho na venda e no estoque (D-50): marca, modelo e estado obrigatorios; IMEI (com digito
 * verificador, a mesma regra da OS), cor e armazenamento opcionais. As chaves de erro sao as das telas.
 * D-61: o tipo (celular, tablet, relogio, fone e caixa de som) vem da tela; quem chama sem a chave "type" (codigo
 * anterior a D-61) grava celular. Relogio e fone nao tem IMEI.
 */
final readonly class DeviceData
{
    private function __construct(
        public string $brand,
        public string $model,
        public DeviceCondition $condition,
        public ?string $imei,
        public ?string $color,
        public ?string $storage,
        public DeviceType $type = DeviceType::Phone,
    ) {}

    /** @param  array{type?: string, brand?: string, model?: string, condition?: string, imei?: string, color?: string, storage?: string}  $in */
    public static function fromInput(array $in): self
    {
        $erros = [];
        $texto = fn (string $v): string => trim((string) preg_replace('/\s+/u', ' ', $v));
        $marca = $texto($in['brand'] ?? '');
        $modelo = $texto($in['model'] ?? '');
        $cor = $texto($in['color'] ?? '');
        $memoria = StorageText::normalize($in['storage'] ?? '');
        $imeiDigitado = trim($in['imei'] ?? '');
        $tipo = array_key_exists('type', $in) ? DeviceType::tryFrom($in['type']) : DeviceType::Phone;
        if ($tipo === null) {
            $erros['deviceType'] = 'Escolha o tipo do aparelho.';
        }
        if (mb_strlen($marca) < 2 || mb_strlen($marca) > 60) {
            $erros['deviceBrand'] = 'Informe a marca com 2 a 60 caracteres.';
        }
        if (mb_strlen($modelo) < 1 || mb_strlen($modelo) > 80) {
            $erros['deviceModel'] = 'Informe o modelo com até 80 caracteres.';
        }
        $estado = DeviceCondition::tryFrom($in['condition'] ?? '');
        if ($estado === null) {
            $erros['deviceCondition'] = 'Escolha se o aparelho é novo, seminovo ou usado.';
        }
        $imei = $imeiDigitado === '' ? null : Imei::normalize($imeiDigitado);
        if ($imeiDigitado !== '' && $tipo !== null && ! $tipo->hasImei()) {
            $erros['deviceImei'] = 'Relógio, fone e caixa de som não têm IMEI: deixe em branco.';
        } elseif ($imeiDigitado !== '' && $imei === null) {
            $erros['deviceImei'] = 'O IMEI deve ter 15 dígitos e dígito verificador válido.';
        }
        if (mb_strlen($cor) > 40) {
            $erros['deviceColor'] = 'A cor pode ter até 40 caracteres.';
        }
        if (mb_strlen($memoria) > 20) {
            $erros['deviceStorage'] = 'O armazenamento pode ter até 20 caracteres (ex.: 128 GB).';
        }
        if ($erros !== [] || $estado === null) {
            throw ValidationException::withMessages($erros);
        }

        return new self($marca, $modelo, $estado, $imei, $cor === '' ? null : $cor, $memoria === '' ? null : $memoria, $tipo);
    }

    /** Nome curto do aparelho: marca, modelo e armazenamento. */
    public function name(): string
    {
        return trim($this->brand.' '.$this->model.($this->storage === null ? '' : ' '.$this->storage));
    }

    /** @return array<string, string|null> colunas device_* */
    public function columns(): array
    {
        return [
            'device_type' => $this->type->value,
            'device_brand' => $this->brand,
            'device_model' => $this->model,
            'device_condition' => $this->condition->value,
            'device_imei' => $this->imei,
            'device_color' => $this->color,
            'device_storage' => $this->storage,
        ];
    }
}
