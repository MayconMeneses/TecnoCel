<?php

namespace App\Domain\ServiceOrders\Data;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Devices\StorageText;
use App\Domain\ServiceOrders\Enums\LockAccessStatus;
use App\Domain\ServiceOrders\Imei;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Dados validados do recebimento (secao 11). As chaves de erro sao os nomes das propriedades do formulario.
 * Nao existe campo de senha, PIN ou padrao: so o indicador de desbloqueio (D-06, OS-001).
 * D-61: tipo do aparelho e armazenamento (opcional); quem chama sem eles (codigo anterior) grava celular sem
 * armazenamento. Relogio e fone/caixa de som nao tem IMEI.
 */
final readonly class IntakeData
{
    private function __construct(
        public string $brand,
        public string $model,
        public ?string $imei,
        public ?string $color,
        public ?string $physicalCondition,
        public ?string $accessories,
        public LockAccessStatus $lockAccessStatus,
        public string $reportedDefect,
        public ?Carbon $expectedAt,
        public DeviceType $type = DeviceType::Phone,
        public ?string $storage = null,
    ) {}

    public static function make(
        string $brand,
        string $model,
        string $imei,
        string $color,
        string $physicalCondition,
        string $accessories,
        string $lockStatus,
        string $reportedDefect,
        string $expectedDate,
        string $type = 'phone',
        string $storage = '',
    ): self {
        $erros = [];
        $marca = self::linha($brand);
        $modelo = self::linha($model);
        $cor = self::linha($color);
        $condicao = self::texto($physicalCondition);
        $acessorios = self::texto($accessories);
        $defeito = self::texto($reportedDefect);
        $memoria = StorageText::normalize(self::linha($storage));
        $tipo = DeviceType::tryFrom($type);
        if ($tipo === null) {
            $erros['deviceType'] = 'Escolha o tipo do aparelho.';
        }

        if (mb_strlen($marca) < 2 || mb_strlen($marca) > 60) {
            $erros['brand'] = 'A marca deve ter de 2 a 60 caracteres.';
        }
        if (mb_strlen($modelo) < 1 || mb_strlen($modelo) > 80) {
            $erros['model'] = 'O modelo deve ter de 1 a 80 caracteres.';
        }
        $imeiValido = null;
        if (trim($imei) !== '' && $tipo !== null && ! $tipo->hasImei()) {
            $erros['imei'] = 'Relógio, fone e caixa de som não têm IMEI: deixe em branco.';
        } elseif (trim($imei) !== '') {
            $imeiValido = Imei::normalize($imei);
            if ($imeiValido === null) {
                $erros['imei'] = 'O IMEI deve ter 15 dígitos e dígito verificador válido. Deixe em branco se não houver.';
            }
        }
        if (mb_strlen($memoria) > 20) {
            $erros['storage'] = 'O armazenamento aceita até 20 caracteres (ex.: 128 GB).';
        }
        if (mb_strlen($cor) > 40) {
            $erros['color'] = 'A cor aceita até 40 caracteres.';
        }
        if (mb_strlen($condicao) > 1000) {
            $erros['physicalCondition'] = 'As condições físicas aceitam até 1000 caracteres.';
        }
        if (mb_strlen($acessorios) > 500) {
            $erros['accessories'] = 'Os acessórios aceitam até 500 caracteres.';
        }
        $bloqueio = LockAccessStatus::tryFrom($lockStatus);
        if ($bloqueio === null) {
            $erros['lockStatus'] = 'Escolha uma das opções de desbloqueio.';
        }
        if (mb_strlen($defeito) < 3 || mb_strlen($defeito) > 1000) {
            $erros['reportedDefect'] = 'Descreva o defeito informado com 3 a 1000 caracteres.';
        }
        $prazo = null;
        if (trim($expectedDate) !== '') {
            $prazo = self::prazo(trim($expectedDate));
            if ($prazo === null) {
                $erros['expectedDate'] = 'Informe um prazo previsto de hoje até dois anos à frente.';
            }
        }
        if ($erros !== [] || $bloqueio === null) {
            throw ValidationException::withMessages($erros);
        }

        return new self($marca, $modelo, $imeiValido, $cor === '' ? null : $cor, $condicao === '' ? null : $condicao, $acessorios === '' ? null : $acessorios, $bloqueio, $defeito, $prazo, $tipo, $memoria === '' ? null : $memoria);
    }

    /** Fim do dia informado no fuso America/Fortaleza; null se a data for invalida, passada ou distante demais. */
    private static function prazo(string $data): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) !== 1) {
            return null;
        }
        try {
            $dia = CarbonImmutable::createFromFormat('!Y-m-d', $data, 'America/Fortaleza');
        } catch (InvalidFormatException) {
            return null;
        }
        if ($dia->format('Y-m-d') !== $data) {
            return null;
        }
        $hoje = CarbonImmutable::now('America/Fortaleza')->startOfDay();
        if ($dia < $hoje || $dia > $hoje->addYears(2)) {
            return null;
        }

        return Carbon::instance($dia->endOfDay()->setMicroseconds(0));
    }

    /** Uma linha: sem caracteres de controle, espacos colapsados. */
    private static function linha(string $valor): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::semControle($valor)));
    }

    /** Varias linhas: sem caracteres de controle (exceto quebra de linha), quebras normalizadas. */
    private static function texto(string $valor): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", self::semControle($valor)));
    }

    private static function semControle(string $valor): string
    {
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valor);
    }
}
